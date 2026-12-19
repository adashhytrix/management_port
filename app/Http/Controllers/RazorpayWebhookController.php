<?php

namespace App\Http\Controllers;

use App\Models\SaasSubscription;
use App\Services\RazorpayBilling;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayBilling $billing): Response
    {
        abort_unless($billing->configured(), 503);
        $body = $request->getContent();
        abort_if(strlen($body) > 1024 * 1024, 413);
        $signature = $request->header('X-Razorpay-Signature');
        abort_unless(is_string($signature) && preg_match('/^[a-f0-9]{64}$/', $signature) === 1
            && hash_equals(hash_hmac('sha256', $body, config('services.razorpay.webhook_secret')), $signature), 401);
        $payload = json_decode($body, true);
        abort_unless(is_array($payload) && is_string($payload['event'] ?? null), 400);
        if (! str_starts_with($payload['event'], 'subscription.')) {
            return response('', 204);
        }
        $id = data_get($payload, 'payload.subscription.entity.id');
        $eventId = $request->header('X-Razorpay-Event-Id');
        abort_unless(is_string($id) && preg_match('/^sub_[A-Za-z0-9]{14}$/', $id) === 1
            && is_string($eventId) && $eventId !== '' && strlen($eventId) <= 255, 400);
        try {
            DB::transaction(function () use ($id, $eventId, $billing) {
                $subscription = SaasSubscription::where('provider_subscription_id', $id)->with('plan')->lockForUpdate()->first();
                if (! $subscription || in_array($subscription->operation_state, ['creating', 'cancelling'], true)) {
                    throw new RuntimeException('Subscription is not ready for reconciliation.');
                }
                if (DB::table('saas_webhook_events')->where('event_id', $eventId)->exists()) {
                    return;
                }
                $result = $billing->subscriptionDetails($billing->subscription($id), $subscription->plan->provider_plan_id, $id);
                $state = $subscription->operation_state;
                if ($state === 'cancel_unknown' && $result['status'] === 'cancelled') {
                    $state = 'idle';
                }
                $subscription->update(['status' => $result['status'], 'operation_state' => $state,
                    'current_end' => isset($result['current_end']) ? CarbonImmutable::createFromTimestampUTC($result['current_end']) : null]);
                DB::table('saas_webhook_events')->insert(['event_id' => $eventId, 'saas_subscription_id' => $subscription->id,
                    'created_at' => now(), 'updated_at' => now()]);
            }, 3);
        } catch (ConnectionException|RuntimeException $exception) {
            Log::warning('Razorpay subscription webhook reconciliation failed.');

            return response('Reconciliation unavailable.', 503);
        }

        return response('', 204);
    }
}
