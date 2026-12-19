<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use RuntimeException;

class ForgotPassword extends Component
{
    public string $email = '';

    public bool $sent = false;

    public function sendLink(): void
    {
        $this->validate(['email' => ['required', 'email', 'max:255']]);

        $key = 'password-reset-request:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many requests. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }
        RateLimiter::hit($key, 60);

        $status = Password::sendResetLink(['email' => $this->email]);
        if (! in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            throw new RuntimeException('Unable to request a password reset link.');
        }

        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')->layout('layouts.public', ['title' => 'Forgot password']);
    }
}
