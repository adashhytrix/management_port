<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

class ResetPassword extends Component
{
    #[Locked]
    public string $token;

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function resetPassword(): void
    {
        $credentials = $this->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::reset($credentials, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
            event(new PasswordReset($user));
        });

        if (in_array($status, [Password::INVALID_TOKEN, Password::INVALID_USER], true)) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired.']);
        }
        if ($status !== Password::PASSWORD_RESET) {
            throw new RuntimeException('Unable to reset the password.');
        }

        session()->flash('status', 'Your password has been reset. You can now sign in.');
        $this->redirectRoute('login');
    }

    public function render()
    {
        return view('livewire.auth.reset-password')->layout('layouts.public', ['title' => 'Reset password']);
    }
}
