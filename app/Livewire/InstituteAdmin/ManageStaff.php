<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ManageStaff extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $invite_name = '';

    public string $invite_email = '';

    public ?string $latestInviteUrl = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('institute-admin'), 403);
    }

    private function staffQuery(): Builder
    {
        return User::query()
            ->where('institute_id', auth()->user()->institute_id)
            ->whereHas('role', fn (Builder $query) => $query->where('slug', 'staff'));
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $staff = $this->staffQuery()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $staff->id;
        $this->name = $staff->name;
        $this->email = $staff->email;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $staff = $this->editingId === null ? null : $this->staffQuery()->findOrFail($this->editingId);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff?->id)],
            'password' => [$staff ? 'nullable' : 'required', 'confirmed', Password::min(12)],
        ]);

        DB::transaction(function () use ($staff, $data) {
            if ($staff === null) {
                $role = Role::where('slug', 'staff')->firstOrFail();
                DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
                User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role_id' => $role->id,
                    'institute_id' => auth()->user()->institute_id,
                ]);

                return;
            }

            if ($staff->email !== $data['email']) {
                DB::table('password_reset_tokens')->whereIn('email', [$staff->email, $data['email']])->delete();
                $staff->email_verified_at = null;
            }
            $staff->name = $data['name'];
            $staff->email = $data['email'];
            if (! empty($data['password'])) {
                $staff->password = $data['password'];
                $staff->remember_token = Str::random(60);
                DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
            }
            $staff->save();
        });

        $this->resetForm();
        $this->resetPage();
        session()->flash('staff_status', 'Staff account saved.');
    }

    public function setActive(int $id, bool $active): void
    {
        $staff = $this->staffQuery()->findOrFail($id);
        DB::transaction(function () use ($staff, $active) {
            $staff->is_active = $active;
            if (! $active) {
                $staff->remember_token = Str::random(60);
                DB::table('password_reset_tokens')->where('email', $staff->email)->delete();
                DB::table('sessions')->where('user_id', $staff->id)->delete();
            }
            $staff->save();
        });

        session()->flash('staff_status', $active ? 'Staff account activated.' : 'Staff account deactivated.');
    }

    public function invite(): void
    {
        $data = $this->validate([
            'invite_name' => ['required', 'string', 'max:255'],
            'invite_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ]);
        $token = Str::random(48);
        StaffInvitation::query()->where('email', strtolower($data['invite_email']))
            ->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
        StaffInvitation::create([
            'organization_id' => auth()->user()->institute_id,
            'name' => trim($data['invite_name']),
            'email' => strtolower(trim($data['invite_email'])),
            'token_hash' => hash('sha256', $token),
            'invited_by' => auth()->id(),
            'expires_at' => now()->addHours(48),
        ]);
        $this->latestInviteUrl = route('staff.invitation.accept', ['token' => $token]);
        $this->reset(['invite_name', 'invite_email']);
        session()->flash('staff_status', 'Invitation created. Copy the one-time link before leaving this page.');
    }

    public function revokeInvitation(int $id): void
    {
        StaffInvitation::query()->findOrFail($id)->update(['revoked_at' => now()]);
        session()->flash('staff_status', 'Invitation revoked.');
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'showForm', 'name', 'email', 'password', 'password_confirmation']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.institute-admin.manage-staff', [
            'staffMembers' => $this->staffQuery()->orderBy('name')->orderBy('id')->paginate(10),
            'invitations' => StaffInvitation::query()->whereNull('accepted_at')->latest('id')->get(),
        ]);
    }
}
