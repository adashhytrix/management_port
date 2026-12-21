<?php

namespace Database\Seeders;

use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo accounts can only be seeded in a local or testing environment.');
        }

        $accounts = [
            'super-admin' => ['name' => 'Demo Super Admin', 'email' => 'adarshpalcsjm1@gmail.com'],
            'institute-admin' => ['name' => 'Demo Institute Admin', 'email' => 'adarshhytrix@gmail.com'],
            'staff' => ['name' => 'Demo Staff', 'email' => 'staff@demo.example'],
        ];
        $institute = Institute::where('slug', 'demo-institute')->first();
        $this->checkExisting($accounts, $institute);

        $passwords = [];
        foreach ($accounts as $role => $account) {
            if (User::where('email', $account['email'])->exists()) {
                continue;
            }
            if (! $this->command) {
                throw new RuntimeException('Run the demo seeder interactively to enter passwords.');
            }
            $password = $this->command->ask("Password for {$account['email']} (at least 12 characters; input visible)");
            $confirmation = $this->command->ask("Confirm password for {$account['email']} (input visible)");
            if (Validator::make(['password' => $password, 'password_confirmation' => $confirmation], [
                'password' => ['required', 'confirmed', Password::min(12)],
            ])->fails()) {
                throw new RuntimeException("Invalid or unconfirmed password for {$account['email']}; no demo accounts were created.");
            }
            $passwords[$role] = $password;
        }

        DB::transaction(function () use ($accounts, $passwords) {
            $institute = Institute::where('slug', 'demo-institute')->lockForUpdate()->first();
            $this->checkExisting($accounts, $institute);
            $institute ??= Institute::create([
                'name' => 'Demo Institute', 'slug' => 'demo-institute', 'type' => 'coaching', 'is_active' => true,
            ]);
            foreach ($accounts as $role => $account) {
                $roleModel = Role::firstOrCreate(['slug' => $role], ['name' => match ($role) {
                    'super-admin' => 'Super Admin',
                    'institute-admin' => 'Institute Admin',
                    'staff' => 'Staff',
                }]);
                if (User::where('email', $account['email'])->exists()) {
                    continue;
                }
                if (! array_key_exists($role, $passwords)) {
                    throw new RuntimeException('Demo accounts changed while seeding; retry the command.');
                }
                User::create([
                    'name' => $account['name'], 'email' => $account['email'], 'password' => $passwords[$role],
                    'role_id' => $roleModel->id, 'institute_id' => $role === 'super-admin' ? null : $institute->id,
                    'is_active' => true,
                ]);
            }
        });

        $this->command?->info('Demo accounts are ready. Existing passwords were not changed.');
    }

    private function checkExisting(array $accounts, ?Institute $institute): void
    {
        if ($institute && ($institute->name !== 'Demo Institute' || ! $institute->is_active)) {
            throw new RuntimeException('The demo-institute slug belongs to a different or inactive institute.');
        }
        foreach ($accounts as $role => $account) {
            $user = User::where('email', $account['email'])->with('role')->first();
            if ($user && (! $user->is_active || $user->role?->slug !== $role
                || ($role === 'super-admin' ? $user->institute_id !== null : ! $institute || $user->institute_id !== $institute->id))) {
                throw new RuntimeException("Existing account {$account['email']} has a conflicting role, institute, or status.");
            }
        }
    }
}
