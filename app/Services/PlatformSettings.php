<?php

namespace App\Services;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Schema;

class PlatformSettings
{
    public const CONFIG_MAP = [
        'brand_name' => 'brand.name',
        'brand_official_url' => 'brand.official_url',
        'brand_legal_name' => 'brand.legal_name',
        'brand_support_email' => 'brand.support_email',
        'brand_sales_email' => 'brand.sales_email',
        'brand_phone' => 'brand.phone',
        'brand_whatsapp' => 'brand.whatsapp',
        'brand_gstin' => 'brand.gstin',
        'brand_logo' => 'brand.logo',
        'brand_favicon' => 'brand.favicon',
        'mail_host' => 'mail.mailers.smtp.host',
        'mail_port' => 'mail.mailers.smtp.port',
        'mail_username' => 'mail.mailers.smtp.username',
        'mail_password' => 'mail.mailers.smtp.password',
        'mail_scheme' => 'mail.mailers.smtp.scheme',
        'mail_require_tls' => 'mail.mailers.smtp.require_tls',
        'mail_from_address' => 'mail.from.address',
        'mail_from_name' => 'mail.from.name',
        'razorpay_enabled' => 'services.razorpay.enabled',
        'razorpay_key_id' => 'services.razorpay.key_id',
        'razorpay_key_secret' => 'services.razorpay.key_secret',
        'razorpay_webhook_secret' => 'services.razorpay.webhook_secret',
        'whatsapp_enabled' => 'services.whatsapp.enabled',
        'whatsapp_api_version' => 'services.whatsapp.api_version',
        'whatsapp_phone_number_id' => 'services.whatsapp.phone_number_id',
        'whatsapp_token' => 'services.whatsapp.token',
        'whatsapp_allowed_templates' => 'services.whatsapp.allowed_templates',
        'whatsapp_daily_limit' => 'services.whatsapp.daily_limit',
    ];

    public const SECRET_KEYS = [
        'mail_password',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
        'whatsapp_token',
    ];

    public function apply(): void
    {
        if (! Schema::hasTable('platform_settings')) {
            return;
        }

        foreach (PlatformSetting::query()->get(['key', 'value']) as $setting) {
            if (! isset(self::CONFIG_MAP[$setting->key])) {
                continue;
            }

            config()->set(self::CONFIG_MAP[$setting->key], match ($setting->key) {
                'mail_port', 'whatsapp_daily_limit' => (int) $setting->value,
                'mail_require_tls', 'razorpay_enabled', 'whatsapp_enabled' => $setting->value === '1',
                default => $setting->value,
            });
        }

        config()->set('brand.logo_url', $this->assetUrl(config('brand.logo')));
        config()->set('brand.favicon_url', $this->assetUrl(config('brand.favicon')));

        if (PlatformSetting::query()->whereIn('key', [
            'mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_from_address',
        ])->exists()) {
            config()->set('mail.default', 'smtp');
        }
    }

    public function configuredSecrets(): array
    {
        $configured = [];
        foreach (self::SECRET_KEYS as $key) {
            if (filled(config(self::CONFIG_MAP[$key]))) {
                $configured[] = $key;
            }
        }

        if (Schema::hasTable('platform_settings')) {
            $configured = array_merge(
                $configured,
                PlatformSetting::query()->whereIn('key', self::SECRET_KEYS)->pluck('key')->all(),
            );
        }

        return array_values(array_unique($configured));
    }

    public function assetUrl(?string $path): string
    {
        $path = $path ?: 'brand/favicon.svg';

        return str_starts_with($path, 'storage/') ? asset($path) : asset($path);
    }
}
