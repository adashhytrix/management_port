<?php

namespace App\Livewire\Auth;

use App\Enums\InstituteType;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Register extends Component
{
    public string $institute = '';

    public string $type = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function boot(): void
    {
        abort_if(Auth::check(), 403);
    }

    public function register(): void
    {
        $key = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many registration attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }
        RateLimiter::hit($key, 600);

        $data = $this->validate([
            'institute' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(InstituteType::class)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(12)],
        ]);

        $user = DB::transaction(function () use ($data) {
            $role = Role::where('slug', 'institute-admin')->firstOrFail();
            $slug = Str::limit(Str::slug($data['institute']), 180, '');
            $institute = Institute::create([
                'name' => $data['institute'],
                'type' => $data['type'],
                'slug' => ($slug !== '' ? $slug : 'institute').'-'.Str::lower(Str::random(10)),
                'is_active' => true,
            ]);

            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => $role->id,
                'institute_id' => $institute->id,
                'is_active' => true,
            ]);
        });

        Auth::login($user);
        session()->regenerate();
        $this->reset(['password', 'password_confirmation']);
        $this->redirectRoute('institute-admin.dashboard');
    }

    public function render()
    {
        return view('livewire.auth.register', ['types' => InstituteType::cases()])
            ->layout('layouts.public', ['title' => 'Create your account']);
    }
}
