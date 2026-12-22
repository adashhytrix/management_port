<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\Contact;
use App\Livewire\SuperAdmin\Inquiries;
use App\Models\ContactInquiry;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        RateLimiter::clear('register:127.0.0.1');
        RateLimiter::clear('contact:127.0.0.1');
    }

    public function test_public_pages_and_navigation_are_available(): void
    {
        config([
            'brand.support_email' => 'support@example.test',
            'brand.sales_email' => 'sales@example.test',
            'brand.phone' => '+91 9876543210',
            'brand.whatsapp' => '+919876543210',
            'brand.gstin' => '22AAAAA0000A1Z5',
        ]);

        foreach (['home', 'features', 'pricing', 'about', 'compare', 'docs', 'legal', 'contact', 'register'] as $name) {
            $this->get(route($name))->assertOk()
                ->assertSee('Main navigation')->assertSee('sticky-top')->assertSee('Contact')
                ->assertSee('rel="icon"', false)
                ->assertSee('brand/favicon.svg', false)
                ->assertSee('brand-logo-mark', false)
                ->assertSee('support@example.test')
                ->assertSee('sales@example.test')
                ->assertSee('https://wa.me/919876543210', false)
                ->assertSee('22AAAAA0000A1Z5');
        }

        $this->get(route('home'))
            ->assertSee('Built for coaching institutes')
            ->assertSee('admissions, batches, fees, and attendance')
            ->assertSee('Create your workspace in minutes')
            ->assertSee('Adaptable secondary templates')
            ->assertSee('Import CSV or Excel files')
            ->assertSee('export your full student register anytime')
            ->assertSee('Check in a batch')
            ->assertSee('Printable receipts and IDs')
            ->assertSee('Interactive, read-only demo with realistic sample data')
            ->assertSee('Staff / Teacher')
            ->assertSee('Member / Parent');
        $this->get(route('features'))
            ->assertSee('Available Now')
            ->assertSee('Next Up')
            ->assertSee('CSV and Excel migration')
            ->assertSee('Fees and memberships')
            ->assertSee('Overdue reminders')
            ->assertSee('Member and parent portal')
            ->assertDontSee('planned for future phases');
        $this->get(route('pricing'))
            ->assertSee('active students / members')
            ->assertSee('staff seats')
            ->assertSee('Self-serve trial')
            ->assertSee('Assisted onboarding')
            ->assertSee('Is GST included')
            ->assertSee('complete current student register')
            ->assertSee('two business days');
        $this->get(route('compare'))
            ->assertSee('The InstituteFlow you are looking for')
            ->assertSee('instituteflow.in')
            ->assertSee('institflow.com')
            ->assertSee('GitHub InstituteFlow');
        $this->get(route('docs'))->assertSee('Webhook-friendly by design')->assertSee('HMAC-SHA256');
        $this->get(route('home'))
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"SoftwareApplication"', false);
        $this->get(route('sitemap'))->assertOk()->assertSee(route('compare'), false)->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function test_footer_does_not_expose_local_official_url(): void
    {
        config(['brand.official_url' => 'http://127.0.0.1:8000']);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('&copy; '.date('Y'), false)
            ->assertDontSee('Official site:');

        config(['brand.official_url' => 'https://instituteflow.example']);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Official site:')
            ->assertSee('https://instituteflow.example');
    }

    public function test_registration_creates_and_signs_in_an_institute_admin(): void
    {
        Livewire::test(Register::class)
            ->set('institute', 'Example Institute')->set('type', 'school')->set('name', 'Example Admin')
            ->set('email', 'admin@example.test')->set('password', 'a-secure-password')
            ->set('password_confirmation', 'a-secure-password')->call('register')
            ->assertHasNoErrors()->assertRedirect(route('institute-admin.dashboard'));

        $user = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Example Institute', $user->institute->name);
        $this->assertSame('school', $user->institute->type->value);
        $this->assertTrue($user->institute->is_active);
        $this->assertSame('institute-admin', $user->role->slug);
        $this->assertTrue($user->canAccessArea('institute-admin'));
        $this->assertFalse($user->canAccessArea('super-admin'));
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('a-secure-password', $user->password));
        $this->get(route('register'))->assertRedirect(route('institute-admin.dashboard'));
        Livewire::actingAs($user)->test(Register::class)->assertForbidden();
    }

    public function test_registration_creates_a_new_institute_even_when_its_name_matches_an_existing_one(): void
    {
        $existing = Institute::create(['name' => 'Example Institute', 'slug' => 'example-institute']);
        Livewire::test(Register::class)
            ->set('institute', 'Example Institute')->set('type', 'coaching')->set('name', 'Example Admin')
            ->set('email', 'admin@example.test')->set('password', 'a-secure-password')
            ->set('password_confirmation', 'a-secure-password')->call('register')->assertHasNoErrors();

        $registered = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertNotSame($existing->id, $registered->institute_id);
        $this->assertNotSame($existing->slug, $registered->institute->slug);
        $this->assertDatabaseCount('institutes', 2);
    }

    public function test_registration_works_through_the_livewire_http_endpoint(): void
    {
        $page = $this->get(route('register'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);

        $this->postJson('/livewire/update', [
            'components' => [[
                'snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5),
                'updates' => [
                    'institute' => 'HTTP Academy',
                    'type' => 'school',
                    'name' => 'HTTP Admin',
                    'email' => 'http@example.test',
                    'password' => 'a-secure-password',
                    'password_confirmation' => 'a-secure-password',
                ],
                'calls' => [['path' => '', 'method' => 'register', 'params' => []]],
            ]],
        ], ['X-Livewire' => 'true'])->assertOk()
            ->assertJsonPath('components.0.effects.redirect', route('institute-admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'http@example.test']);
    }

    public function test_registration_component_rejects_an_existing_session_on_update(): void
    {
        $page = $this->get(route('register'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $user = User::factory()->create(['role_id' => Role::where('slug', 'super-admin')->firstOrFail()->id]);

        $this->actingAs($user)->postJson('/livewire/update', [
            'components' => [[
                'snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5),
                'updates' => (object) [],
                'calls' => [['path' => '', 'method' => 'register', 'params' => []]],
            ]],
        ], ['X-Livewire' => 'true'])->assertForbidden();
        $this->assertDatabaseCount('institutes', 0);
    }

    public function test_registration_rejects_duplicate_email_and_invalid_password_without_creating_institute(): void
    {
        User::factory()->create(['email' => 'used@example.test', 'role_id' => Role::where('slug', 'super-admin')->firstOrFail()->id]);
        Livewire::test(Register::class)
            ->set('institute', 'Example')->set('type', 'gym')->set('name', 'Admin')->set('email', 'used@example.test')
            ->set('password', 'short')->set('password_confirmation', 'different')->call('register')
            ->assertHasErrors(['email', 'password']);
        $this->assertDatabaseCount('institutes', 0);
        $this->assertGuest();
    }

    public function test_registration_does_not_create_an_institute_when_role_is_missing(): void
    {
        Role::where('slug', 'institute-admin')->delete();
        try {
            Livewire::test(Register::class)
                ->set('institute', 'Example')->set('type', 'library')->set('name', 'Admin')->set('email', 'admin@example.test')
                ->set('password', 'a-secure-password')->set('password_confirmation', 'a-secure-password')
                ->call('register');
            $this->fail('Registration must fail when the administrator role is missing.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame(Role::class, $exception->getModel());
        }
        $this->assertDatabaseCount('institutes', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_is_rate_limited(): void
    {
        RateLimiter::hit('register:127.0.0.1', 600);
        RateLimiter::hit('register:127.0.0.1', 600);
        RateLimiter::hit('register:127.0.0.1', 600);
        RateLimiter::hit('register:127.0.0.1', 600);
        RateLimiter::hit('register:127.0.0.1', 600);
        Livewire::test(Register::class)->call('register')->assertHasErrors(['email'])->assertSee('Too many registration attempts');
        $this->assertDatabaseCount('institutes', 0);
    }

    public function test_contact_inquiry_is_saved_and_only_super_admin_can_access_inbox(): void
    {
        Livewire::test(Contact::class)->set('name', 'Visitor')->set('email', 'visitor@example.test')
            ->set('subject', 'Pricing question')->set('message', '<script>alert(1)</script>')
            ->call('send')->assertHasNoErrors()->assertSee('Your message has been received');
        $this->assertDatabaseHas('contact_inquiries', ['email' => 'visitor@example.test', 'subject' => 'Pricing question']);
        $this->get(route('super-admin.inquiries'))->assertRedirect(route('login'));

        $institute = Institute::create(['name' => 'Example', 'slug' => 'example']);
        foreach (['staff', 'institute-admin'] as $role) {
            $user = User::factory()->create(['institute_id' => $institute->id, 'role_id' => Role::where('slug', $role)->firstOrFail()->id]);
            $this->actingAs($user)->get(route('super-admin.inquiries'))->assertForbidden();
            Livewire::actingAs($user)->test(Inquiries::class)->assertForbidden();
        }
        $super = User::factory()->create(['role_id' => Role::where('slug', 'super-admin')->firstOrFail()->id]);
        $this->actingAs($super)->get(route('super-admin.inquiries'))->assertOk()
            ->assertSee('Pricing question')->assertSee('visitor@example.test')
            ->assertDontSee('<script>alert(1)</script>', false);
        Livewire::actingAs($super)->test(Inquiries::class)
            ->call('markContacted', ContactInquiry::firstOrFail()->id)
            ->assertSee('Inquiry marked as contacted.')
            ->assertSee('Contacted');
        $this->assertDatabaseHas('contact_inquiries', ['email' => 'visitor@example.test', 'status' => 'contacted']);
    }

    public function test_contact_validates_and_rate_limits_submissions(): void
    {
        Livewire::test(Contact::class)->set('email', 'invalid')->set('message', str_repeat('a', 5001))
            ->call('send')->assertHasErrors(['name', 'email', 'subject', 'message']);
        for ($i = 0; $i < 4; $i++) {
            RateLimiter::hit('contact:127.0.0.1', 600);
        }
        Livewire::test(Contact::class)->call('send')->assertHasErrors(['email'])->assertSee('Too many messages');
        $this->assertSame(0, ContactInquiry::count());
    }
}
