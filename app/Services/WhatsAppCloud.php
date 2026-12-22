<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppCloud
{
    public function enabled(): bool
    {
        return config('services.whatsapp.enabled') === true;
    }

    public function configured(): bool
    {
        $version = config('services.whatsapp.api_version');
        $phoneId = config('services.whatsapp.phone_number_id');
        $token = config('services.whatsapp.token');
        $allowed = $this->allowedTemplates();
        $limit = config('services.whatsapp.daily_limit');

        return $this->enabled()
            && is_string($version) && preg_match('/^v\d{1,3}\.\d{1,3}$/', $version) === 1
            && is_string($phoneId) && preg_match('/^\d+$/', $phoneId) === 1
            && is_string($token) && trim($token) !== ''
            && $allowed !== []
            && (is_string($limit) || is_int($limit)) && preg_match('/^\d+$/', (string) $limit) === 1
            && (int) $limit >= 1 && (int) $limit <= 100000;
    }

    /** @return list<string> */
    public function allowedTemplates(): array
    {
        return $this->parseAllowedTemplates(config('services.whatsapp.allowed_templates'));
    }

    public function validAllowedTemplates(string $raw): bool
    {
        return $this->parseAllowedTemplates($raw) !== [];
    }

    /** @return list<string> */
    private function parseAllowedTemplates(mixed $raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }
        $entries = array_map('trim', explode(',', $raw));
        foreach ($entries as $entry) {
            if (preg_match('/^[a-z0-9_]{1,128}:[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})?$/', $entry) !== 1) {
                return [];
            }
        }

        return array_values(array_unique($entries));
    }

    public function allows(string $template, string $language): bool
    {
        return in_array($template.':'.$language, $this->allowedTemplates(), true);
    }

    public function dailyLimit(): int
    {
        if (! $this->configured()) {
            throw new RuntimeException('WhatsApp sender configuration is incomplete or disabled.');
        }

        return (int) config('services.whatsapp.daily_limit');
    }

    /**
     * @param  list<string>  $parameters
     * @return array{status: string, message_id: ?string, outcome: string}
     */
    public function send(string $number, string $template, string $language, array $parameters): array
    {
        if (! $this->configured() || ! $this->allows($template, $language)) {
            throw new RuntimeException('WhatsApp sender configuration is incomplete or disabled.');
        }

        try {
            $response = Http::withToken(config('services.whatsapp.token'))->acceptJson()
                ->connectTimeout(3)->timeout(8)->post(
                    'https://graph.facebook.com/'.config('services.whatsapp.api_version').'/'.config('services.whatsapp.phone_number_id').'/messages',
                    [
                        'messaging_product' => 'whatsapp',
                        'recipient_type' => 'individual',
                        'to' => ltrim($number, '+'),
                        'type' => 'template',
                        'template' => [
                            'name' => $template,
                            'language' => ['code' => $language],
                            'components' => [[
                                'type' => 'body',
                                'parameters' => array_map(fn (string $value) => ['type' => 'text', 'text' => $value], $parameters),
                            ]],
                        ],
                    ],
                );
        } catch (ConnectionException $exception) {
            return ['status' => 'unknown', 'message_id' => null, 'outcome' => 'Connection failed or timed out; delivery is unknown.'];
        }

        $id = $response->json('messages.0.id');
        if ($response->successful() && is_string($id) && $id !== '' && strlen($id) <= 255) {
            return ['status' => 'accepted', 'message_id' => $id, 'outcome' => 'Accepted by Meta; delivery not verified.'];
        }
        if ($response->status() >= 400 && $response->status() < 500 && $response->status() !== 408) {
            return ['status' => 'failed', 'message_id' => null, 'outcome' => 'Meta rejected the request (HTTP '.$response->status().').'];
        }

        return ['status' => 'unknown', 'message_id' => null, 'outcome' => 'Meta response did not confirm acceptance; delivery is unknown.'];
    }
}
