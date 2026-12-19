<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayBilling
{
    public function configured(): bool
    {
        return config('services.razorpay.enabled') === true
            && is_string(config('services.razorpay.key_id')) && trim(config('services.razorpay.key_id')) !== ''
            && is_string(config('services.razorpay.key_secret')) && trim(config('services.razorpay.key_secret')) !== ''
            && is_string(config('services.razorpay.webhook_secret')) && trim(config('services.razorpay.webhook_secret')) !== '';
    }

    private function client(): PendingRequest
    {
        if (! $this->configured()) {
            throw new RuntimeException('Razorpay is disabled or not configured.');
        }

        return Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()->connectTimeout(3)->timeout(10);
    }

    public function plan(string $id): Response
    {
        return $this->client()->get('https://api.razorpay.com/v1/plans/'.$id);
    }

    public function createSubscription(array $data): Response
    {
        return $this->client()->post('https://api.razorpay.com/v1/subscriptions', $data);
    }

    public function subscription(string $id): Response
    {
        return $this->client()->get('https://api.razorpay.com/v1/subscriptions/'.$id);
    }

    public function cancel(string $id): Response
    {
        return $this->client()->post('https://api.razorpay.com/v1/subscriptions/'.$id.'/cancel', ['cancel_at_cycle_end' => false]);
    }

    public function planDetails(Response $response, string $expectedId): array
    {
        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || ($data['id'] ?? null) !== $expectedId
            || ! is_string(data_get($data, 'item.name')) || trim(data_get($data, 'item.name')) === ''
            || mb_strlen(data_get($data, 'item.name')) > 255 || data_get($data, 'item.currency') !== 'INR'
            || ! is_int(data_get($data, 'item.amount')) || data_get($data, 'item.amount') < 1
            || ! in_array($data['period'] ?? null, ['daily', 'weekly', 'monthly', 'yearly'], true)
            || ! is_int($data['interval'] ?? null) || $data['interval'] < 1) {
            throw new RuntimeException('Razorpay plan could not be verified. Check its ID and INR pricing.');
        }

        return ['name' => data_get($data, 'item.name'), 'currency' => 'INR', 'amount_cents' => data_get($data, 'item.amount'),
            'period' => $data['period'], 'interval' => $data['interval']];
    }

    public function subscriptionDetails(Response $response, string $expectedPlan, ?string $expectedId = null): array
    {
        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || ! is_string($data['id'] ?? null)
            || preg_match('/^sub_[A-Za-z0-9]{14}$/', $data['id']) !== 1
            || ($expectedId !== null && $data['id'] !== $expectedId) || ($data['plan_id'] ?? null) !== $expectedPlan
            || ! in_array($data['status'] ?? null, ['created', 'authenticated', 'active', 'pending', 'halted', 'paused', 'cancelled', 'completed', 'expired'], true)
            || (isset($data['current_end']) && (! is_int($data['current_end']) || $data['current_end'] < 0))) {
            throw new RuntimeException('Razorpay subscription response could not be verified.');
        }

        return $data;
    }

    public function checkoutUrl(mixed $url): ?string
    {
        if (! is_string($url) || strlen($url) > 255 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $parts = parse_url($url);

        return ($parts['scheme'] ?? null) === 'https' && ($parts['host'] ?? null) === 'rzp.io'
            && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['port']) ? $url : null;
    }
}
