<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function user(string $role, ?Institute $institute = null): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'institute_id' => $institute?->id,
            'password' => 'correct-password',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('super-admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('institute-admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('staff.dashboard'))->assertRedirect(route('login'));
    }

    public function test_roles_are_restricted_to_their_own_area(): void
    {
        $institute = Institute::create(['name' => 'Example', 'slug' => 'example']);
        $super = $this->user('super-admin');
        $admin = $this->user('institute-admin', $institute);

        $this->actingAs($super)->get(route('super-admin.dashboard'))->assertOk();
        $this->actingAs($super)->get(route('institute-admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('institute-admin.dashboard'))->assertOk()->assertSee('Example');
        $this->actingAs($admin)->get(route('super-admin.dashboard'))->assertForbidden();
    }

    public function test_invalid_or_inactive_institute_assignments_are_denied(): void
    {
        $institute = Institute::create(['name' => 'Inactive', 'slug' => 'inactive', 'is_active' => false]);
        $this->actingAs($this->user('institute-admin', $institute))->get(route('institute-admin.dashboard'))->assertForbidden();
        $this->actingAs($this->user('institute-admin'))->get(route('institute-admin.dashboard'))->assertForbidden();
        $this->actingAs($this->user('super-admin', $institute))->get(route('super-admin.dashboard'))->assertForbidden();
    }

    public function test_login_redirects_to_the_correct_area_and_logout_ends_the_session(): void
    {
        $institute = Institute::create(['name' => 'Example', 'slug' => 'example']);
        $user = $this->user('institute-admin', $institute);

        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'correct-password')
            ->call('login')->assertHasNoErrors()->assertRedirect(route('institute-admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('login'))->assertRedirect(route('institute-admin.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_super_admin_dashboard_loads_when_user_is_restored_from_session(): void
    {
        $user = $this->user('super-admin');

        $this->withSession([
            $this->app['auth']->guard()->getName() => $user->getAuthIdentifier(),
        ])->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('Super Admin Dashboard');
    }

    public function test_login_rejects_bad_credentials_and_invalid_account_assignments(): void
    {
        $user = $this->user('institute-admin');
        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'wrong')
            ->call('login')->assertHasErrors(['email']);
        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'correct-password')
            ->call('login')->assertHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = $this->user('super-admin');
        RateLimiter::clear(strtolower($user->email).'|127.0.0.1');
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)->set('email', $user->email)->set('password', 'wrong')->call('login');
        }
        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'correct-password')
            ->call('login')->assertHasErrors(['email'])->assertSee('Too many login attempts');
        $this->assertGuest();
    }

    public function test_super_admin_can_be_provisioned_without_a_default_password(): void
    {
        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Name', 'Platform Admin')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'a-strong-password')
            ->expectsQuestion('Confirm password', 'a-strong-password')
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($user->canAccessArea('super-admin'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-strong-password', $user->password));
    }

    public function test_provisioning_rejects_mismatched_passwords(): void
    {
        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Name', 'Platform Admin')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'a-strong-password')
            ->expectsQuestion('Confirm password', 'a-different-password')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'admin@example.test']);
    }

    public function test_staff_only_access_their_own_active_workspace(): void
    {
        $institute = Institute::create(['name' => 'Example', 'slug' => 'example']);
        $staff = $this->user('staff', $institute);

        Livewire::test(Login::class)->set('email', $staff->email)->set('password', 'correct-password')
            ->call('login')->assertHasNoErrors()->assertRedirect(route('staff.dashboard'));
        $this->get(route('login'))->assertRedirect(route('staff.dashboard'));
        $this->get(route('staff.dashboard'))->assertOk()->assertSee('Example');
        $this->get(route('institute-admin.dashboard'))->assertForbidden();
        $this->get(route('institute-admin.staff'))->assertForbidden();
        $this->get(route('super-admin.dashboard'))->assertForbidden();

        $staff->is_active = false;
        $staff->save();
        $this->actingAs($staff->fresh())->get(route('staff.dashboard'))->assertForbidden();
    }

    public function test_staff_require_an_active_institute(): void
    {
        $institute = Institute::create(['name' => 'Inactive', 'slug' => 'inactive', 'is_active' => false]);
        $this->actingAs($this->user('staff', $institute))->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($this->user('staff'))->get(route('staff.dashboard'))->assertForbidden();
    }
}
