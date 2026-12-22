<?php

namespace App\Livewire\SuperAdmin;

use App\Models\PlatformSetting;
use App\Services\PlatformSettings;
use App\Services\RazorpayBilling;
use App\Services\WhatsAppCloud;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ManagePlatformSettings extends Component
{
    use WithFileUploads;

    public string $brand_name = '';

    public string $brand_official_url = '';

    public string $brand_legal_name = '';

    public string $brand_support_email = '';

    public string $brand_sales_email = '';

    public string $brand_phone = '';

    public string $brand_whatsapp = '';

    public string $brand_gstin = '';

    public ?TemporaryUploadedFile $brand_logo_upload = null;

    public ?TemporaryUploadedFile $brand_favicon_upload = null;

    public string $mail_host = '';

    public int $mail_port = 587;

    public string $mail_username = '';

    public string $mail_password = '';

    public string $mail_scheme = 'smtp';

    public bool $mail_require_tls = true;

    public string $mail_from_address = '';

    public string $mail_from_name = '';

    public bool $razorpay_enabled = false;

    public string $razorpay_key_id = '';

    public string $razorpay_key_secret = '';

    public string $razorpay_webhook_secret = '';

    public bool $whatsapp_enabled = false;

    public string $whatsapp_api_version = '';

    public string $whatsapp_phone_number_id = '';

    public string $whatsapp_token = '';

    public string $whatsapp_allowed_templates = '';

    public int $whatsapp_daily_limit = 500;

    public array $configuredSecrets = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('super-admin'), 403);
    }

    public function mount(PlatformSettings $settings): void
    {
        foreach (PlatformSettings::CONFIG_MAP as $key => $path) {
            if (in_array($key, PlatformSettings::SECRET_KEYS, true)) {
                continue;
            }
            $this->{$key} = match ($key) {
                'mail_port', 'whatsapp_daily_limit' => (int) config($path),
                'mail_require_tls', 'razorpay_enabled', 'whatsapp_enabled' => (bool) config($path),
                default => (string) (config($path) ?? ''),
            };
        }
        $this->configuredSecrets = $settings->configuredSecrets();
    }

    public function saveBranding(): void
    {
        $data = $this->validate([
            'brand_name' => ['required', 'string', 'max:120'],
            'brand_official_url' => ['required', 'url:http,https', 'max:255'],
            'brand_legal_name' => ['nullable', 'string', 'max:160'],
            'brand_support_email' => ['nullable', 'email', 'max:255'],
            'brand_sales_email' => ['nullable', 'email', 'max:255'],
            'brand_phone' => ['nullable', 'string', 'max:40'],
            'brand_whatsapp' => ['nullable', 'regex:/^\+[1-9]\d{7,14}$/'],
            'brand_gstin' => ['nullable', 'string', 'max:20'],
            'brand_logo_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'brand_favicon_upload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,ico', 'max:512'],
        ]);

        foreach (['brand_logo_upload' => 'brand_logo', 'brand_favicon_upload' => 'brand_favicon'] as $uploadKey => $settingKey) {
            if (! $data[$uploadKey]) {
                unset($data[$uploadKey]);
                continue;
            }
            $old = PlatformSetting::where('key', $settingKey)->value('value');
            $path = $data[$uploadKey]->store('branding', 'public');
            $data[$settingKey] = 'storage/'.$path;
            if (is_string($old) && str_starts_with($old, 'storage/branding/')) {
                Storage::disk('public')->delete(substr($old, strlen('storage/')));
            }
            unset($data[$uploadKey]);
        }

        $this->persist($data, 'Branding settings saved.');
        $this->brand_logo_upload = null;
        $this->brand_favicon_upload = null;
    }

    public function removeBrandAsset(string $key): void
    {
        if (! in_array($key, ['brand_logo', 'brand_favicon'], true)) {
            return;
        }
        $setting = PlatformSetting::where('key', $key)->first();
        if ($setting && is_string($setting->value) && str_starts_with($setting->value, 'storage/branding/')) {
            Storage::disk('public')->delete(substr($setting->value, strlen('storage/')));
        }
        $setting?->delete();
        config()->set($key === 'brand_logo' ? 'brand.logo' : 'brand.favicon',
            $key === 'brand_logo' ? 'brand/instituteflow-logo.svg' : 'brand/favicon.svg');
        app(PlatformSettings::class)->apply();
        session()->flash('settings_status', 'Brand asset removed. The default asset is active.');
    }

    public function saveMail(): void
    {
        $data = $this->validate([
            'mail_host' => ['required', 'string', 'max:255'],
            'mail_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:1000'],
            'mail_scheme' => ['required', Rule::in(['smtp', 'smtps'])],
            'mail_require_tls' => ['boolean'],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:120'],
        ]);

        $this->persist($data, 'Email / SMTP settings saved.');
    }

    public function saveRazorpay(): void
    {
        $data = $this->validate([
            'razorpay_enabled' => ['boolean'],
            'razorpay_key_id' => ['nullable', 'required_if:razorpay_enabled,true', 'string', 'max:255'],
            'razorpay_key_secret' => ['nullable', 'string', 'max:1000'],
            'razorpay_webhook_secret' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['razorpay_enabled']) {
            $this->requireSecret('razorpay_key_secret');
            $this->requireSecret('razorpay_webhook_secret');
        }

        $this->persist($data, 'Razorpay settings saved.');
    }

    public function saveWhatsApp(): void
    {
        $data = $this->validate([
            'whatsapp_enabled' => ['boolean'],
            'whatsapp_api_version' => ['nullable', 'required_if:whatsapp_enabled,true', 'regex:/^v\d{1,3}\.\d{1,3}$/'],
            'whatsapp_phone_number_id' => ['nullable', 'required_if:whatsapp_enabled,true', 'regex:/^\d+$/'],
            'whatsapp_token' => ['nullable', 'string', 'max:2000'],
            'whatsapp_allowed_templates' => ['nullable', 'required_if:whatsapp_enabled,true', 'string', 'max:2000', function ($attribute, $value, $fail) {
                if ($value && app(WhatsAppCloud::class)->validAllowedTemplates((string) $value) === false) {
                    $fail('Use comma-separated template:language values, for example fee_reminder:en_US.');
                }
            }],
            'whatsapp_daily_limit' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        if ($data['whatsapp_enabled']) {
            $this->requireSecret('whatsapp_token');
        }

        $this->persist($data, 'WhatsApp settings saved.');
    }

    private function persist(array $data, string $message): void
    {
        foreach ($data as $key => $value) {
            if (in_array($key, PlatformSettings::SECRET_KEYS, true) && $value === '') {
                continue;
            }
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            PlatformSetting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'updated_by' => auth()->id()],
            );
        }

        session()->flash('settings_status', $message);
        app(PlatformSettings::class)->apply();
        Mail::purge('smtp');
        $this->configuredSecrets = app(PlatformSettings::class)->configuredSecrets();
    }

    public function restoreDefaults(): void
    {
        PlatformSetting::query()->delete();
        session()->flash('settings_status', 'Database overrides removed. Environment defaults are active after reload.');
        $this->redirectRoute('super-admin.settings');
    }

    private function requireSecret(string $key): void
    {
        if ($this->{$key} === '' && ! in_array($key, app(PlatformSettings::class)->configuredSecrets(), true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $key => 'This secret is required when the integration is enabled.',
            ]);
        }
    }

    public function render()
    {
        return view('livewire.super-admin.manage-platform-settings', [
            'statuses' => [
                'branding' => filled(config('brand.name')),
                'mail' => config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host')) && filled(config('mail.from.address')),
                'razorpay' => app(RazorpayBilling::class)->configured(),
                'whatsapp' => app(WhatsAppCloud::class)->configured(),
            ],
        ]);
    }
}
