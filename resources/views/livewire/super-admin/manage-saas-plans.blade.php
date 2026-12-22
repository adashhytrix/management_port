<div>
    @if (session('plan_status')) <div class="alert alert-success">{{ session('plan_status') }}</div> @endif
    @if (session('plan_error')) <div class="alert alert-warning">{{ session('plan_error') }}</div> @endif
    <x-card title="Add a Razorpay plan" class="mb-4">
        <p>First create an INR plan in the configured Razorpay account. Its price, name and interval are verified from Razorpay. The number of billing cycles applies to each new subscription.</p>
        <form wire:submit="add" class="row">
            <div class="col-md-6"><x-form-input name="provider_plan_id" label="Razorpay plan ID" wire:model="provider_plan_id" required /></div>
            <div class="col-md-3"><x-form-input name="total_count" label="Billing cycles" type="number" min="1" max="1200" wire:model="total_count" required /></div>
            <div class="col-md-3 d-flex align-items-center mb-3"><button class="btn btn-primary" wire:loading.attr="disabled">Verify and add</button></div>
        </form>
    </x-card>
    @if ($editingId)
        <x-card title="Edit plan settings" class="mb-4">
            <p class="small text-muted-portal">Provider name, currency, price, and interval are immutable because they are verified against Razorpay. Changes apply to new subscriptions only.</p>
            <form wire:submit="update" class="row">
                <div class="col-md-4"><x-form-input name="edit_total_count" label="Billing cycles" type="number" min="1" max="1200" wire:model="edit_total_count" required /></div>
                <div class="col-md-4 d-flex align-items-center pt-md-4 mb-3"><div class="form-check form-switch"><input id="edit_enabled" class="form-check-input" type="checkbox" wire:model="edit_enabled"><label class="form-check-label" for="edit_enabled">Available to institutes</label></div></div>
                <div class="col-md-4 d-flex align-items-center justify-content-end gap-2 mb-3"><button type="button" class="btn btn-outline-secondary" wire:click="cancelEdit">Cancel</button><button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Save plan</button></div>
            </form>
        </x-card>
    @endif
    <x-card title="Configured plans" class="mb-4"><x-table><thead><tr><th>Name</th><th>Price</th><th>Interval</th><th>Cycles</th><th>Status</th><th>Action</th></tr></thead><tbody>
        @forelse ($plans as $plan)
            <tr><td>{{ $plan->name }}<small class="d-block">{{ $plan->provider_plan_id }}</small></td>
                <td>INR {{ \App\Support\Money::format($plan->amount_cents) }}</td><td>Every {{ $plan->interval }} {{ $plan->period }}</td>
                <td>{{ $plan->total_count }}<small class="d-block text-muted-portal">{{ $plan->subscriptions_count }} subscription(s)</small></td><td><span class="badge {{ $plan->billing_mode === 'manual' ? 'text-bg-info' : ($plan->enabled ? 'text-bg-success' : 'text-bg-secondary') }}">{{ $plan->billing_mode === 'manual' ? 'Manual / display' : ($plan->enabled ? 'Available' : 'Hidden') }}</span></td>
                <td class="text-nowrap"><button class="btn btn-sm btn-outline-primary me-1" wire:click="edit({{ $plan->id }})">Edit</button><button class="btn btn-sm btn-outline-secondary me-1" wire:click="setEnabled({{ $plan->id }}, {{ $plan->enabled ? 'false' : 'true' }})">{{ $plan->enabled ? 'Disable' : 'Enable' }}</button><button class="btn btn-sm btn-outline-danger" wire:click="delete({{ $plan->id }})" wire:confirm="Delete this unused plan?" @if ($plan->subscriptions_count > 0) disabled title="Plan has subscription history" @endif>Delete</button></td></tr>
        @empty <tr><td colspan="6">No SaaS plans configured.</td></tr> @endforelse
    </tbody></x-table></x-card>
    <x-card title="Recent subscriptions">
        <p class="small text-muted-portal">The latest 50 records. For uncertain or interrupted operations, check Razorpay using the request token before taking any action.</p>
        <x-table><thead><tr><th>Institute</th><th>Plan</th><th>Status</th><th>Provider ID / request token</th></tr></thead><tbody>
        @forelse ($recentSubscriptions as $subscription)
            <tr><td>{{ $subscription->institute->name }}</td><td>{{ $subscription->plan->name }}</td>
                <td>{{ $subscription->status }} / {{ $subscription->operation_state }}</td>
                <td>{{ $subscription->provider_subscription_id ?? 'No confirmed ID' }}<small class="d-block text-break">{{ $subscription->request_token }}</small></td></tr>
        @empty <tr><td colspan="4">No subscriptions yet.</td></tr> @endforelse
        </tbody></x-table>
    </x-card>
</div>
