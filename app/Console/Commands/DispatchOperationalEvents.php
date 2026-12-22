<?php

namespace App\Console\Commands;

use App\Models\OperationalEvent;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class DispatchOperationalEvents extends Command
{
    protected $signature = 'webhooks:dispatch-operational {--limit=100}';

    protected $description = 'Deliver pending operational events to the configured webhook endpoint';

    public function handle(): int
    {
        $url = config('services.operational_webhook.url');
        $secret = config('services.operational_webhook.secret');
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false || ! str_starts_with($url, 'https://')
            || ! is_string($secret) || trim($secret) === '') {
            $this->warn('Operational webhook URL and secret are not configured.');

            return self::SUCCESS;
        }

        $limit = max(1, min(500, (int) $this->option('limit')));
        $events = OperationalEvent::withoutGlobalScopes()->whereNull('delivered_at')
            ->where('available_at', '<=', now())->orderBy('id')->limit($limit)->get();
        $sent = 0;
        foreach ($events as $event) {
            $body = json_encode([
                'id' => $event->id,
                'event_key' => $event->event_key,
                'type' => $event->event_type,
                'organization_id' => $event->organization_id,
                'subject_type' => $event->subject_type,
                'subject_id' => $event->subject_id,
                'payload' => $event->payload,
                'occurred_at' => $event->created_at?->toIso8601String(),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            try {
                $response = Http::connectTimeout(3)->timeout(8)
                    ->withHeaders([
                        'Idempotency-Key' => $event->event_key,
                        'X-Event-Signature' => hash_hmac('sha256', $body, $secret),
                    ])->withBody($body, 'application/json')->post($url);
            } catch (ConnectionException) {
                continue;
            }
            if ($response->successful()) {
                $event->update(['delivered_at' => now()]);
                $sent++;
            }
        }
        $this->info("Delivered {$sent} operational event(s).");

        return self::SUCCESS;
    }
}
