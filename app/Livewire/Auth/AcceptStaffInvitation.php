<?php

namespace App\Livewire\Auth;

use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class AcceptStaffInvitation extends Component
{
    public string $token = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?StaffInvitation $invitation = null;

    public function mount(string $token): void
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{48}$/', $token) === 1, 404);
        $this->token = $token;
        $this->invitation = StaffInvitation::withoutGlobalScopes()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();
    }

    public function accept(): void
    {
        $this->validate([
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $user = DB::transaction(function () {
            $invitation = StaffInvitation::withoutGlobalScopes()->where('token_hash', hash('sha256', $this->token))
                ->lockForUpdate()->firstOrFail();
            abort_unless($invitation->isOpen(), 410);
            abort_if(User::withoutGlobalScopes()->where('email', $invitation->email)->exists(), 409);
            $role = Role::where('slug', 'staff')->firstOrFail();
            $user = User::withoutGlobalScopes()->create([
                'name' => $invitation->name,
                'email' => $invitation->email,
                'password' => $this->password,
                'role_id' => $role->id,
                'institute_id' => $invitation->organization_id,
                'organization_id' => $invitation->organization_id,
                'is_active' => true,
            ]);
            $invitation->update(['accepted_at' => now()]);

            return $user;
        }, 3);

        Auth::login($user);
        session()->regenerate();
        $this->redirectRoute('staff.dashboard', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.accept-staff-invitation')->layout('layouts.public', ['title' => 'Accept staff invitation']);
    }
}
