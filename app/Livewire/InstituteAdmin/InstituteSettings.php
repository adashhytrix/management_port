<?php

namespace App\Livewire\InstituteAdmin;

use Livewire\Component;

class InstituteSettings extends Component
{
    public string $timezone = '';

    public string $currency = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('institute-admin'), 403);
    }

    public function mount(): void
    {
        $institute = auth()->user()->institute;
        $this->timezone = $institute->timezone ?? '';
        $this->currency = $institute->currency ?? '';
    }

    public function save(): void
    {
        $this->currency = strtoupper(trim($this->currency));
        $data = $this->validate([
            'timezone' => ['nullable', 'timezone'],
            'currency' => ['nullable', 'regex:/^[A-Z]{3}$/'],
        ], [
            'currency.regex' => 'Enter a three-letter currency code.',
        ]);

        auth()->user()->institute()->firstOrFail()->update([
            'timezone' => $data['timezone'] === '' ? null : $data['timezone'],
            'currency' => $data['currency'] === '' ? null : $data['currency'],
        ]);
        session()->flash('settings_status', 'Institute settings updated.');
    }

    public function render()
    {
        return view('livewire.institute-admin.institute-settings', [
            'timezones' => timezone_identifiers_list(),
            'defaultTimezone' => config('app.timezone'),
        ]);
    }
}
