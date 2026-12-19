<div>
    @if (session('subscription_status')) <div class="alert alert-success">{{ session('subscription_status') }}</div> @endif
    @error('subscription') <div class="alert alert-warning">{{ $message }}</div> @enderror
    @if (! $configured) <div class="alert alert-warning">Online billing is not configured. Contact the platform administrator.</div> @endif
    <x-card title="Current subscription" class="mb-4">
        <p>Subscription status is informational and does not change institute access.</p>
        @if ($subscription)
            <p>{{ $subscription->plan->name }} · {{ ucfirst($subscription->status) }} @if($subscription->operation_state !== 'idle') · {{ str_replace('_', ' ', $subscription->operation_state) }} @endif</p>
            @if ($subscription->current_end) <p>Current cycle ends {{ $subscription->current_end->copy()->timezone(auth()->user()->institute->timezone ?? config('app.timezone'))->format('Y-m-d H:i T') }}.</p> @endif
            @if ($subscription->operation_state === 'idle' && $subscription->status === 'created' && $subscription->checkout_url)
                <a class="btn btn-primary" href="{{ $subscription->checkout_url }}" target="_blank" rel="noopener noreferrer">Authorize on Razorpay</a>
            @endif
            @if ($subscription->operation_state === 'idle' && $subscription->provider_subscription_id && ! in_array($subscription->status, ['cancelled', 'completed', 'expired'], true))
                <button class="btn btn-outline-danger" wire:click="cancel({{ $subscription->id }})" wire:confirm="Cancel this subscription immediately? Future charges will stop, but this does not issue a refund." wire:loading.attr="disabled">Cancel immediately</button>
            @endif
        @else <p>No subscription yet.</p> @endif
    </x-card>
    <x-card title="Available plans">
        <p>Plans are recurring charges. Razorpay handles authorization and payments; cancellation does not issue refunds.</p>
        <x-table><thead><tr><th>Plan</th><th>Recurring price</th><th>Billing cycles</th><th>Action</th></tr></thead><tbody>
            @forelse ($plans as $plan)
                <tr><td>{{ $plan->name }}</td><td>INR {{ \App\Support\Money::format($plan->amount_cents) }} every {{ $plan->interval }} {{ $plan->period }}</td>
                    <td>{{ $plan->total_count }}</td><td><button class="btn btn-sm btn-primary" wire:click="subscribe({{ $plan->id }})" wire:confirm="Create this recurring Razorpay subscription?" wire:loading.attr="disabled" @disabled(! $configured)>Subscribe</button></td></tr>
            @empty <tr><td colspan="4">No plans are available.</td></tr> @endforelse
        </tbody></x-table>
    </x-card>
</div>
