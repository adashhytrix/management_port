<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_interactive_seeder_creates_accounts_without_resetting_existing_passwords(): void
    {
        $this->artisan('db:seed', ['--class' => DemoAccountsSeeder::class])
            ->expectsQuestion('Password for superadmin@demo.example (at least 12 characters)', 'super-password-123')
            ->expectsQuestion('Confirm password for superadmin@demo.example', 'super-password-123')
            ->expectsQuestion('Password for admin@demo.example (at least 12 characters)', 'admin-password-123')
            ->expectsQuestion('Confirm password for admin@demo.example', 'admin-password-123')
            ->expectsQuestion('Password for staff@demo.example (at least 12 characters)', 'staff-password-123')
            ->expectsQuestion('Confirm password for staff@demo.example', 'staff-password-123')
            ->assertSuccessful();

        foreach ([
            'superadmin@demo.example' => ['super-admin', 'super-password-123'],
            'admin@demo.example' => ['institute-admin', 'admin-password-123'],
            'staff@demo.example' => ['staff', 'staff-password-123'],
        ] as $email => [$area, $password]) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($area, $user->dashboardArea());
            $this->assertTrue(Hash::check($password, $user->password));
        }
        $hash = User::where('email', 'admin@demo.example')->firstOrFail()->password;
        $this->artisan('db:seed', ['--class' => DemoAccountsSeeder::class])->assertSuccessful();
        $this->assertSame($hash, User::where('email', 'admin@demo.example')->firstOrFail()->password);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('institutes', 1);
    }

    public function test_invalid_password_does_not_create_any_accounts(): void
    {
        try {
            $this->artisan('db:seed', ['--class' => DemoAccountsSeeder::class])
                ->expectsQuestion('Password for superadmin@demo.example (at least 12 characters)', 'short')
                ->expectsQuestion('Confirm password for superadmin@demo.example', 'short')
                ->run();
            $this->fail('Invalid password was accepted.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Invalid or unconfirmed password', $exception->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('institutes', 0);
    }

    public function test_conflicting_institute_is_not_modified(): void
    {
        Institute::create(['name' => 'Other Institute', 'slug' => 'demo-institute']);
        try {
            $this->artisan('db:seed', ['--class' => DemoAccountsSeeder::class])->run();
            $this->fail('Conflicting institute was accepted.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('different or inactive institute', $exception->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('institutes', ['slug' => 'demo-institute', 'name' => 'Other Institute']);
    }

    public function test_demo_seeder_refuses_production_even_with_force(): void
    {
        $this->app['env'] = 'production';
        try {
            try {
                $this->artisan('db:seed', ['--class' => DemoAccountsSeeder::class, '--force' => true])->run();
                $this->fail('Production seeding was allowed.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('only be seeded in a local or testing environment', $exception->getMessage());
            }
            $this->assertDatabaseCount('users', 0);
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
