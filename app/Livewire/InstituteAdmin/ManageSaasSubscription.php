<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\Institute;
use App\Models\SaasPlan;
use App\Models\SaasSubscription;
use App\Services\RazorpayBilling;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use RuntimeException;

class ManageSaasSubscription extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('institute-admin'), 403);
    }

    public function subscribe(int $id, RazorpayBilling $billing): void
    {
        $plan = SaasPlan::where('enabled', true)->where('billing_mode', 'razorpay')->findOrFail($id);
        if (! $billing->configured()) {
            throw ValidationException::withMessages(['subscription' => 'Online billing is disabled or not configured.']);
        }
        try {
            $details = $billing->planDetails($billing->plan($plan->provider_plan_id), $plan->provider_plan_id);
        } catch (ConnectionException|RuntimeException $exception) {
            throw ValidationException::withMessages(['subscription' => 'Could not verify this plan with Razorpay. No subscription was created.']);
        }
        foreach ($details as $key => $value) {
            if ($value !== $plan->$key) {
                throw ValidationException::withMessages(['subscription' => 'The provider plan differs from the displayed plan. Contact the platform administrator.']);
            }
        }
        $subscription = DB::transaction(function () use ($plan) {
            $institute = Institute::whereKey(auth()->user()->institute_id)->lockForUpdate()->firstOrFail();
            $current = SaasSubscription::where('institute_id', $institute->id)->latest('id')->first();
            if ($current && ($current->operation_state !== 'idle' || ! in_array($current->status, ['cancelled', 'completed', 'expired'], true))) {
                throw ValidationException::withMessages(['subscription' => 'An existing or uncertain subscription must be resolved first.']);
            }
            $lockedPlan = SaasPlan::whereKey($plan->id)->where('enabled', true)->lockForUpdate()->firstOrFail();
            foreach (['provider_plan_id', 'name', 'amount_cents', 'currency', 'period', 'interval', 'total_count'] as $field) {
                if ($lockedPlan->$field !== $plan->$field) {
                    throw ValidationException::withMessages(['subscription' => 'The plan changed. Reload and try again.']);
                }
            }

            return SaasSubscription::create(['institute_id' => $institute->id, 'saas_plan_id' => $plan->id,
                'request_token' => (string) Str::uuid(), 'status' => 'unknown', 'operation_state' => 'creating']);
        });

        try {
            $response = $billing->createSubscription([
                'plan_id' => $plan->provider_plan_id, 'quantity' => 1, 'total_count' => $plan->total_count,
                'customer_notify' => false, 'notes' => ['request_token' => $subscription->request_token],
            ]);
            $result = $billing->subscriptionDetails($response, $plan->provider_plan_id);
        } catch (ConnectionException|RuntimeException $exception) {
            $subscription->update(['operation_state' => 'create_unknown']);
            throw ValidationException::withMessages(['subscription' => 'Creation outcome is uncertain. Contact the platform administrator; do not retry.']);
        }
        $subscription->update([
            'provider_subscription_id' => $result['id'], 'status' => $result['status'],
            'checkout_url' => $billing->checkoutUrl($result['short_url'] ?? null), 'operation_state' => 'idle',
            'current_end' => isset($result['current_end']) ? CarbonImmutable::createFromTimestampUTC($result['current_end']) : null,
        ]);
        if (! $subscription->checkout_url) {
            throw ValidationException::withMessages(['subscription' => 'Razorpay did not return a valid checkout link. Contact the platform administrator.']);
        }
        session()->flash('subscription_status', 'Subscription created. Complete authorization using the secure Razorpay link.');
    }

    public function cancel(int $id, RazorpayBilling $billing): void
    {
        if (! $billing->configured()) {
            throw ValidationException::withMessages(['subscription' => 'Online billing is disabled or not configured.']);
        }
        $subscription = DB::transaction(function () use ($id) {
            $item = SaasSubscription::where('institute_id', auth()->user()->institute_id)->with('plan')->lockForUpdate()->findOrFail($id);
            if ($item->operation_state !== 'idle' || ! $item->provider_subscription_id
                || in_array($item->status, ['cancelled', 'completed', 'expired'], true)) {
                throw ValidationException::withMessages(['subscription' => 'This subscription cannot be cancelled automatically.']);
            }
            $item->update(['operation_state' => 'cancelling']);

            return $item;
        });
        try {
            $response = $billing->cancel($subscription->provider_subscription_id);
            $result = $billing->subscriptionDetails($response, $subscription->plan->provider_plan_id, $subscription->provider_subscription_id);
            if ($result['status'] !== 'cancelled') {
                throw new RuntimeException('Cancellation not confirmed.');
            }
        } catch (ConnectionException|RuntimeException $exception) {
            $subscription->update(['operation_state' => 'cancel_unknown']);
            throw ValidationException::withMessages(['subscription' => 'Cancellation outcome is uncertain. Contact the platform administrator.']);
        }
        $subscription->update(['status' => 'cancelled', 'operation_state' => 'idle', 'checkout_url' => null]);
        session()->flash('subscription_status', 'Subscription cancelled. Existing institute access is unchanged.');
    }

    public function render(RazorpayBilling $billing)
    {
        return view('livewire.institute-admin.manage-saas-subscription', [
            'plans' => SaasPlan::where('enabled', true)->where('billing_mode', 'razorpay')->orderBy('name')->get(),
            'subscription' => SaasSubscription::where('institute_id', auth()->user()->institute_id)->with('plan')->latest('id')->first(),
            'configured' => $billing->configured(),
        ]);
    }
}
