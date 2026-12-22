<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\InstituteAdmin\InstituteProfile;
use App\Livewire\InstituteAdmin\InstituteSettings;
use App\Livewire\SuperAdmin\ManageInstitutes;
use App\Livewire\SuperAdmin\ManagePlatformSettings;
use App\Models\PlatformSetting;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class InstituteManagementTest extends TestCase
{
    use RefreshDatabase;

    private Institute $own;

    private Institute $other;

    private User $admin;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->own = Institute::create(['name' => 'Own Institute', 'slug' => 'own']);
        $this->other = Institute::create(['name' => 'Other Institute', 'slug' => 'other', 'type' => 'gym']);
        $this->admin = $this->user('institute-admin', $this->own);
        $this->super = $this->user('super-admin');
        RateLimiter::clear('register:127.0.0.1');
    }

    private function user(string $role, ?Institute $institute = null, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'institute_id' => $institute?->id,
        ], $attributes));
    }

    public function test_registration_requires_one_supported_institute_type(): void
    {
        Livewire::test(Register::class)->set('institute', 'Example')->set('type', 'unknown')
            ->set('name', 'Admin')->set('email', 'new@example.test')
            ->set('password', 'a-secure-password')->set('password_confirmation', 'a-secure-password')
            ->call('register')->assertHasErrors(['type']);
        $this->assertDatabaseCount('institutes', 2);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_admin_can_update_only_their_own_profile_and_legacy_type_is_unset(): void
    {
        $this->assertNull($this->own->fresh()->type);
        $this->actingAs($this->admin)->get(route('institute-admin.profile'))->assertOk();
        Livewire::actingAs($this->admin)->test(InstituteProfile::class)
            ->assertSet('type', '')->set('name', 'Updated Institute')->set('type', 'library')
            ->set('contact_email', 'contact@example.test')->set('phone', '+1 555 0100')
            ->set('address', '123 Example Street')->set('website', 'https://example.test')
            ->call('save')->assertHasNoErrors()->assertSee('Institute profile updated.');

        $this->assertDatabaseHas('institutes', [
            'id' => $this->own->id, 'name' => 'Updated Institute', 'type' => 'library',
            'contact_email' => 'contact@example.test', 'phone' => '+1 555 0100',
            'address' => '123 Example Street', 'website' => 'https://example.test',
        ]);
        $this->assertDatabaseHas('institutes', ['id' => $this->other->id, 'name' => 'Other Institute', 'type' => 'gym']);
    }

    public function test_profile_validation_rejects_invalid_values(): void
    {
        Livewire::actingAs($this->admin)->test(InstituteProfile::class)
            ->set('type', 'invalid')->set('contact_email', 'not-an-email')->set('website', 'javascript:alert(1)')
            ->call('save')->assertHasErrors(['type', 'contact_email', 'website']);
        $this->assertDatabaseHas('institutes', ['id' => $this->own->id, 'name' => 'Own Institute', 'type' => null]);
    }

    public function test_admin_can_save_and_clear_validated_settings_without_affecting_other_institutes(): void
    {
        $this->actingAs($this->admin)->get(route('institute-admin.settings'))->assertOk();
        Livewire::actingAs($this->admin)->test(InstituteSettings::class)
            ->set('timezone', 'Invalid/Timezone')->set('currency', '12')
            ->call('save')->assertHasErrors(['timezone', 'currency']);
        Livewire::actingAs($this->admin)->test(InstituteSettings::class)
            ->set('timezone', 'Asia/Kolkata')->set('currency', 'inr')
            ->call('save')->assertHasNoErrors()->assertSee('Institute settings updated.');
        $this->assertDatabaseHas('institutes', ['id' => $this->own->id, 'timezone' => 'Asia/Kolkata', 'currency' => 'INR']);
        $this->assertDatabaseHas('institutes', ['id' => $this->other->id, 'timezone' => null, 'currency' => null]);

        Livewire::actingAs($this->admin)->test(InstituteSettings::class)
            ->set('timezone', '')->set('currency', '')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('institutes', ['id' => $this->own->id, 'timezone' => null, 'currency' => null]);
    }

    public function test_timezone_changes_dashboard_calendar_boundaries_and_display_dates(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'UTC'));
        $this->own->update(['timezone' => 'America/Los_Angeles']);
        $student = $this->own->students()->create(['name' => 'Timezone Student']);
        $structure = $this->own->feeStructures()->create([
            'name' => 'Timezone Fee', 'currency' => 'USD', 'amount_cents' => 10000,
        ]);
        foreach (['2026-02-28', '2026-03-01', '2026-03-31', '2026-04-01'] as $index => $paidOn) {
            $fee = $this->own->studentFees()->create([
                'student_id' => $student->id,
                'fee_structure_id' => $structure->id,
                'created_by' => $this->admin->id,
                'fee_name' => 'Timezone Fee',
                'currency' => 'USD',
                'amount_cents' => 10000,
                'due_on' => $paidOn,
                'request_token' => (string) \Illuminate\Support\Str::uuid(),
            ]);
            $payment = $fee->payments()->make([
                'created_by' => $this->admin->id,
                'amount_cents' => ($index + 1) * 100,
                'paid_on' => $paidOn,
                'method' => 'cash',
                'request_token' => (string) \Illuminate\Support\Str::uuid(),
            ]);
            $payment->institute_id = $this->own->id;
            $payment->save();
        }
        $this->own->update(['currency' => 'USD']);

        $this->actingAs($this->admin->fresh())->get(route('institute-admin.dashboard'))
            ->assertOk()->assertViewHas('dashboardTimezone', 'America/Los_Angeles')
            ->assertViewHas('trend', [
                'labels' => ['Nov 2025', 'Dec 2025', 'Jan 2026', 'Feb 2026', 'Mar 2026', 'Apr 2026'],
                'values' => [0, 0, 0, 0, 2, 4],
            ])
            ->assertSee('Feb 28, 2026')->assertSee('Mar 31, 2026');
    }

    public function test_super_admin_can_list_and_change_institute_status_and_access_is_blocked(): void
    {
        $this->actingAs($this->super)->get(route('super-admin.institutes'))->assertOk()
            ->assertSee('Own Institute')->assertSee('Other Institute')->assertSee('Not set')->assertSee('Gym');
        Livewire::actingAs($this->super)->test(ManageInstitutes::class)
            ->call('setActive', $this->own->id, false)->assertHasNoErrors()->assertSee('Institute deactivated.');
        $this->assertFalse($this->own->fresh()->is_active);
        $this->assertTrue($this->other->fresh()->is_active);
        $this->actingAs($this->admin->fresh())->get(route('institute-admin.profile'))->assertForbidden();

        Livewire::actingAs($this->super)->test(ManageInstitutes::class)
            ->call('setActive', $this->own->id, true)->assertHasNoErrors();
        $this->actingAs($this->admin->fresh())->get(route('institute-admin.profile'))->assertOk();
    }

    public function test_super_admin_can_create_an_institute_and_administrator(): void
    {
        $component = Livewire::actingAs($this->super)->test(ManageInstitutes::class)
            ->call('create')
            ->assertSet('showForm', true)
            ->set('institute', 'New Academy')
            ->set('type', 'coaching')
            ->set('name', 'New Admin')
            ->set('email', 'new-admin@example.test')
            ->set('password', 'secure-password-123')
            ->set('password_confirmation', 'secure-password-123')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false)
            ->assertSee('Institute and administrator created.');

        $institute = Institute::where('name', 'New Academy')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'name' => 'New Admin',
            'email' => 'new-admin@example.test',
            'institute_id' => $institute->id,
            'role_id' => Role::where('slug', 'institute-admin')->value('id'),
            'is_active' => true,
        ]);
    }

    public function test_super_admin_can_edit_basic_institute_details(): void
    {
        Livewire::actingAs($this->super)->test(ManageInstitutes::class)
            ->call('edit', $this->own->id)
            ->assertSet('editingId', $this->own->id)
            ->set('editName', 'Updated Institute')
            ->set('editType', 'coaching')
            ->set('editContactEmail', 'contact@example.test')
            ->set('editPhone', '+91 5555555555')
            ->set('editWebsite', 'https://example.test')
            ->set('editAddress', 'Main Street')
            ->set('editTimezone', 'Asia/Kolkata')
            ->set('editCurrency', 'INR')
            ->set('editActive', false)
            ->call('saveEdit')
            ->assertHasNoErrors()
            ->assertSet('editingId', null)
            ->assertSee('Institute details updated.');

        $this->assertDatabaseHas('institutes', [
            'id' => $this->own->id,
            'name' => 'Updated Institute',
            'type' => 'coaching',
            'contact_email' => 'contact@example.test',
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'is_active' => false,
        ]);
    }

    public function test_super_admin_can_filter_institutes_by_status(): void
    {
        $this->own->update(['is_active' => false]);

        $this->actingAs($this->super)->get(route('super-admin.institutes', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Other Institute')
            ->assertDontSee('Own Institute');

        $this->actingAs($this->super)->get(route('super-admin.institutes', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Own Institute')
            ->assertDontSee('Other Institute');
    }

    public function test_institute_management_is_restricted_by_role(): void
    {
        $staff = $this->user('staff', $this->own);
        $this->get(route('super-admin.institutes'))->assertRedirect(route('login'));
        $this->actingAs($staff)->get(route('institute-admin.profile'))->assertForbidden();
        $this->actingAs($staff)->get(route('institute-admin.settings'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('super-admin.institutes'))->assertForbidden();
        Livewire::actingAs($staff)->test(InstituteProfile::class)->assertForbidden();
        Livewire::actingAs($staff)->test(InstituteSettings::class)->assertForbidden();
        Livewire::actingAs($this->admin)->test(ManageInstitutes::class)->assertForbidden();

        foreach (['super-admin.users', 'super-admin.subscriptions', 'super-admin.audit-logs', 'super-admin.settings'] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertForbidden();
        }
    }

    public function test_super_admin_can_update_and_restore_platform_settings(): void
    {
        $component = Livewire::actingAs($this->super)->test(ManagePlatformSettings::class)
            ->set('brand_name', 'Managed InstituteFlow')
            ->set('brand_official_url', 'https://managed.example.test')
            ->set('brand_whatsapp', '+919876543210')
            ->set('mail_host', 'smtp.example.test')
            ->set('mail_port', 587)
            ->set('mail_username', 'mailer')
            ->set('mail_password', 'secret-password')
            ->set('mail_scheme', 'smtp')
            ->set('mail_require_tls', true)
            ->set('mail_from_address', 'noreply@example.test')
            ->set('mail_from_name', 'Managed InstituteFlow')
            ->set('razorpay_enabled', true)
            ->set('razorpay_key_id', 'rzp_test_123')
            ->set('razorpay_key_secret', 'razorpay-secret')
            ->set('razorpay_webhook_secret', 'webhook-secret');
        $component->call('saveBranding')->assertHasNoErrors();
        $component->call('saveMail')
            ->assertHasNoErrors()
            ->assertSee('Email / SMTP settings saved.');
        $component->call('saveRazorpay')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('platform_settings', ['key' => 'brand_name', 'updated_by' => $this->super->id]);
        $this->assertNotSame('secret-password', PlatformSetting::where('key', 'mail_password')->firstOrFail()->getRawOriginal('value'));
        $this->assertSame('Managed InstituteFlow', PlatformSetting::where('key', 'brand_name')->firstOrFail()->value);
        $this->assertSame('https://managed.example.test', PlatformSetting::where('key', 'brand_official_url')->firstOrFail()->value);
        $this->assertSame('+919876543210', PlatformSetting::where('key', 'brand_whatsapp')->firstOrFail()->value);

        Livewire::actingAs($this->super)->test(ManagePlatformSettings::class)
            ->call('restoreDefaults')
            ->assertRedirect(route('super-admin.settings'));
        $this->assertDatabaseCount('platform_settings', 0);
    }

    public function test_platform_settings_are_restricted_to_super_admin(): void
    {
        Livewire::actingAs($this->admin)->test(ManagePlatformSettings::class)->assertForbidden();
    }

    public function test_platform_setting_forms_validate_only_their_own_section(): void
    {
        $component = Livewire::actingAs($this->super)->test(ManagePlatformSettings::class)
            ->set('mail_host', '')
            ->set('brand_name', 'Independent Brand')
            ->call('saveBranding')
            ->assertHasNoErrors()
            ->assertSee('Branding settings saved.');

        $component->set('whatsapp_enabled', true)
            ->set('whatsapp_api_version', 'v24.0')
            ->set('whatsapp_phone_number_id', '123456')
            ->set('whatsapp_token', 'test-token')
            ->set('whatsapp_allowed_templates', 'invalid template')
            ->call('saveWhatsApp')
            ->assertHasErrors(['whatsapp_allowed_templates']);
    }

    public function test_super_admin_can_upload_and_remove_brand_assets(): void
    {
        Storage::fake('public');

        $component = Livewire::actingAs($this->super)->test(ManagePlatformSettings::class)
            ->set('brand_name', 'Branded Platform')
            ->set('brand_logo_upload', UploadedFile::fake()->image('logo.png', 200, 200))
            ->set('brand_favicon_upload', UploadedFile::fake()->image('favicon.png', 64, 64))
            ->call('saveBranding')
            ->assertHasNoErrors();

        $logo = PlatformSetting::where('key', 'brand_logo')->firstOrFail()->value;
        $favicon = PlatformSetting::where('key', 'brand_favicon')->firstOrFail()->value;
        Storage::disk('public')->assertExists(substr($logo, strlen('storage/')));
        Storage::disk('public')->assertExists(substr($favicon, strlen('storage/')));

        $component->call('removeBrandAsset', 'brand_logo');
        $this->assertDatabaseMissing('platform_settings', ['key' => 'brand_logo']);
        Storage::disk('public')->assertMissing(substr($logo, strlen('storage/')));
    }
}
