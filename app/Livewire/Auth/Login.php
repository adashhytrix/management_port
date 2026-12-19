<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::transliterate(Str::lower($this->email).'|'.request()->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::attempt($credentials, $this->remember)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'The provided credentials are incorrect.']);
        }

        $user = Auth::user();
        $area = $user->dashboardArea();

        if ($area === null) {
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'This account cannot access the application.']);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->redirectRoute($area.'.dashboard');
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('layouts.public', ['title' => 'Sign in']);
    }
}
