<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\Institute;
use App\Models\WhatsAppReminder;
use App\Models\WhatsAppReminderSetting;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloud;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ManageWhatsAppReminders extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $template_name = '';

    public string $language = '';

    public string $selected_template_id = '';

    public string $hour = '9';

    public bool $enabled = false;

    public function boot(): void
    {
        Gate::authorize('viewAny', WhatsAppTemplate::class);
        Gate::authorize('viewAny', WhatsAppReminder::class);
        Gate::authorize('viewAny', WhatsAppReminderSetting::class);
    }

    public function mount(): void
    {
        $setting = WhatsAppReminderSetting::where('institute_id', auth()->user()->institute_id)->first();
        if ($setting) {
            Gate::authorize('view', $setting);
            $this->selected_template_id = $setting->whatsapp_template_id === null ? '' : (string) $setting->whatsapp_template_id;
            $this->hour = (string) $setting->hour;
            $this->enabled = $setting->enabled;
        }
    }

    private function templates(): Builder
    {
        return WhatsAppTemplate::query()->where('institute_id', auth()->user()->institute_id);
    }

    public function addTemplate(WhatsAppCloud $cloud): void
    {
        Gate::authorize('create', WhatsAppTemplate::class);
        $this->template_name = trim($this->template_name);
        $this->language = trim($this->language);
        $data = $this->validate([
            'template_name' => ['required', 'string', 'max:128', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('whatsapp_templates', 'name')->where('institute_id', auth()->user()->institute_id)->where('language', $this->language)],
            'language' => ['required', 'string', 'max:20', 'regex:/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})?$/'],
        ]);
        if (! $cloud->allows($data['template_name'], $data['language'])) {
            throw ValidationException::withMessages(['template_name' => 'This template and language are not on the platform allowlist.']);
        }
        auth()->user()->institute->whatsappTemplates()->create(['name' => $data['template_name'], 'language' => $data['language']]);
        $this->reset(['template_name', 'language']);
        session()->flash('reminder_status', 'Template reference added. Confirm its approval in Meta before enabling reminders.');
    }

    public function deleteTemplate(int $id): void
    {
        $deleted = DB::transaction(function () use ($id) {
            $template = $this->templates()->lockForUpdate()->findOrFail($id);
            Gate::authorize('delete', $template);
            if ($template->reminders()->exists() || WhatsAppReminderSetting::where('whatsapp_template_id', $id)->exists()) {
                return false;
            }
            $template->delete();

            return true;
        });
        if (! $deleted) {
            session()->flash('reminder_error', 'This template is referenced by settings or reminder history and cannot be deleted.');

            return;
        }
        session()->flash('reminder_status', 'Template reference deleted.');
    }

    public function saveSettings(WhatsAppCloud $cloud): void
    {
        $instituteId = auth()->user()->institute_id;
        $data = $this->validate([
            'selected_template_id' => [Rule::requiredIf($this->enabled), 'nullable', 'integer',
                Rule::exists('whatsapp_templates', 'id')->where('institute_id', $instituteId)],
            'hour' => ['required', 'integer', 'min:0', 'max:23'],
            'enabled' => ['boolean'],
        ]);
        if ($data['enabled'] && ! $cloud->configured()) {
            throw ValidationException::withMessages(['enabled' => 'The platform WhatsApp sender is disabled or not configured.']);
        }
        DB::transaction(function () use ($data, $instituteId, $cloud) {
            $institute = Institute::whereKey($instituteId)->lockForUpdate()->firstOrFail();
            if ($data['selected_template_id'] !== '') {
                $template = $this->templates()->lockForUpdate()->findOrFail($data['selected_template_id']);
                Gate::authorize('view', $template);
                if ($data['enabled'] && ! $cloud->allows($template->name, $template->language)) {
                    throw ValidationException::withMessages(['selected_template_id' => 'This template is not on the platform allowlist.']);
                }
            }
            $setting = $institute->whatsappReminderSetting()->first();
            Gate::authorize($setting ? 'update' : 'create', $setting ?? WhatsAppReminderSetting::class);
            $institute->whatsappReminderSetting()->updateOrCreate([], [
                'whatsapp_template_id' => $data['selected_template_id'] === '' ? null : $data['selected_template_id'],
                'hour' => (int) $data['hour'],
                'enabled' => $data['enabled'],
            ]);
        });
        session()->flash('reminder_status', 'Reminder settings saved.');
    }

    public function render(WhatsAppCloud $cloud)
    {
        return view('livewire.institute-admin.manage-whats-app-reminders', [
            'senderReady' => $cloud->configured(),
            'templates' => $this->templates()->orderBy('name')->orderBy('language')->get(),
            'reminders' => WhatsAppReminder::where('institute_id', auth()->user()->institute_id)
                ->with(['studentFee.student', 'template'])->orderByDesc('id')->paginate(10),
            'timezone' => auth()->user()->institute->timezone ?? config('app.timezone'),
            'allowedTemplates' => $cloud->allowedTemplates(),
            'dailyLimit' => $cloud->configured() ? $cloud->dailyLimit() : null,
        ]);
    }
}
