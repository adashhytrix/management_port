<?php

namespace App\Livewire\SuperAdmin;

use App\Enums\InstituteType;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithPagination;

class ManageInstitutes extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public bool $showForm = false;

    public string $institute = '';

    public string $type = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $status = 'all';

    public ?int $editingId = null;

    public string $editName = '';

    public string $editType = '';

    public string $editContactEmail = '';

    public string $editPhone = '';

    public string $editAddress = '';

    public string $editWebsite = '';

    public string $editTimezone = '';

    public string $editCurrency = '';

    public bool $editActive = true;

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('super-admin'), 403);
    }

    public function mount(): void
    {
        $this->showForm = request()->boolean('create');
        $requestedStatus = request()->string('status')->toString();
        if (in_array($requestedStatus, ['active', 'inactive'], true)) {
            $this->status = $requestedStatus;
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $institute = Institute::query()->findOrFail($id);
        $this->editingId = $institute->id;
        $this->editName = $institute->name;
        $this->editType = $institute->type?->value ?? '';
        $this->editContactEmail = $institute->contact_email ?? '';
        $this->editPhone = $institute->phone ?? '';
        $this->editAddress = $institute->address ?? '';
        $this->editWebsite = $institute->website ?? '';
        $this->editTimezone = $institute->timezone ?? '';
        $this->editCurrency = $institute->currency ?? '';
        $this->editActive = $institute->is_active;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        $institute = Institute::query()->findOrFail($this->editingId);
        $data = $this->validate([
            'editName' => ['required', 'string', 'max:150'],
            'editType' => ['required', Rule::enum(InstituteType::class)],
            'editContactEmail' => ['nullable', 'email', 'max:255'],
            'editPhone' => ['nullable', 'string', 'max:40'],
            'editAddress' => ['nullable', 'string', 'max:2000'],
            'editWebsite' => ['nullable', 'url:http,https', 'max:255'],
            'editTimezone' => ['nullable', Rule::in(timezone_identifiers_list())],
            'editCurrency' => ['nullable', 'regex:/^[A-Z]{3}$/'],
            'editActive' => ['boolean'],
        ]);

        $institute->update([
            'name' => $data['editName'],
            'type' => $data['editType'],
            'contact_email' => $data['editContactEmail'] ?: null,
            'phone' => $data['editPhone'] ?: null,
            'address' => $data['editAddress'] ?: null,
            'website' => $data['editWebsite'] ?: null,
            'timezone' => $data['editTimezone'] ?: null,
            'currency' => $data['editCurrency'] ?: null,
            'is_active' => $data['editActive'],
        ]);

        session()->flash('institute_status', 'Institute details updated.');
        $this->cancelEdit();
    }

    public function cancelEdit(): void
    {
        $this->reset([
            'editingId', 'editName', 'editType', 'editContactEmail', 'editPhone',
            'editAddress', 'editWebsite', 'editTimezone', 'editCurrency',
        ]);
        $this->editActive = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'institute' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(InstituteType::class)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(12)],
        ]);

        DB::transaction(function () use ($data) {
            $role = Role::where('slug', 'institute-admin')->firstOrFail();
            $slug = Str::limit(Str::slug($data['institute']), 180, '');
            $institute = Institute::create([
                'name' => $data['institute'],
                'type' => $data['type'],
                'slug' => ($slug !== '' ? $slug : 'institute').'-'.Str::lower(Str::random(10)),
                'is_active' => true,
            ]);

            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
            User::withoutGlobalScopes()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => $role->id,
                'institute_id' => $institute->id,
                'is_active' => true,
            ]);
        });

        session()->flash('institute_status', 'Institute and administrator created.');
        $this->resetForm();
        $this->resetPage();
    }

    public function setActive(int $id, bool $active): void
    {
        Institute::query()->findOrFail($id)->update(['is_active' => $active]);
        session()->flash('institute_status', $active ? 'Institute activated.' : 'Institute deactivated.');
    }

    public function render()
    {
        $institutes = Institute::query()
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')->orderBy('id')->paginate(10);

        return view('livewire.super-admin.manage-institutes', [
            'institutes' => $institutes,
            'types' => InstituteType::cases(),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['institute', 'type', 'name', 'email', 'password', 'password_confirmation']);
        $this->showForm = false;
        $this->cancelEdit();
    }
}
