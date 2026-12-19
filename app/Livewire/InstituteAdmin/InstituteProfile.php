<?php

namespace App\Livewire\InstituteAdmin;

use App\Enums\InstituteType;
use Illuminate\Validation\Rule;
use Livewire\Component;

class InstituteProfile extends Component
{
    public string $name = '';

    public string $type = '';

    public string $contact_email = '';

    public string $phone = '';

    public string $address = '';

    public string $website = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('institute-admin'), 403);
    }

    public function mount(): void
    {
        $institute = auth()->user()->institute;
        $this->name = $institute->name;
        $this->type = $institute->type?->value ?? '';
        $this->contact_email = $institute->contact_email ?? '';
        $this->phone = $institute->phone ?? '';
        $this->address = $institute->address ?? '';
        $this->website = $institute->website ?? '';
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(InstituteType::class)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
        ]);
        foreach (['contact_email', 'phone', 'address', 'website'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }

        auth()->user()->institute()->firstOrFail()->update($data);
        session()->flash('profile_status', 'Institute profile updated.');
    }

    public function render()
    {
        return view('livewire.institute-admin.institute-profile', ['types' => InstituteType::cases()]);
    }
}
