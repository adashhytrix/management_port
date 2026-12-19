<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\InstituteAdmin\InstituteProfile;
use App\Livewire\InstituteAdmin\InstituteSettings;
use App\Livewire\SuperAdmin\ManageInstitutes;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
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
        foreach (['2026-03-01 07:59:59', '2026-03-01 08:00:00', '2026-04-01 06:59:59', '2026-04-01 07:00:00'] as $date) {
            $this->user('staff', $this->own, ['created_at' => $date]);
        }

        $this->actingAs($this->admin->fresh())->get(route('institute-admin.dashboard'))
            ->assertOk()->assertViewHas('dashboardTimezone', 'America/Los_Angeles')
            ->assertViewHas('trend', [
                'labels' => ['Nov 2025', 'Dec 2025', 'Jan 2026', 'Feb 2026', 'Mar 2026', 'Apr 2026'],
                'values' => [0, 0, 0, 1, 2, 1],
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
    }
}
