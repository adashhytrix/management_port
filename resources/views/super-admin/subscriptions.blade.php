@extends('layouts.super-admin')
@section('title', 'Subscriptions')
@section('content')
<p class="eyebrow mb-2">Growth &amp; Billing</p><h1 class="h2 fw-bold">Subscriptions</h1><p class="text-muted-portal mb-4">Current provider subscriptions and billing states across institutes.</p>
<x-card title="Subscription records"><x-table><thead><tr><th>Institute</th><th>Plan</th><th>Status</th><th>Renews through</th></tr></thead><tbody>
@forelse ($subscriptions as $subscription)
    <tr><td class="fw-semibold">{{ $subscription->institute?->name ?? 'Unknown institute' }}</td><td>{{ $subscription->plan?->name ?? 'Unavailable plan' }}</td><td><span class="badge {{ $subscription->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($subscription->status) }}</span></td><td>{{ $subscription->current_end?->format('M j, Y') ?? 'Not confirmed' }}</td></tr>
@empty
    <tr><td colspan="4" class="text-muted-portal py-4">No subscriptions yet. Configure a SaaS plan, then institutes can start billing.</td></tr>
@endforelse
</tbody></x-table><div class="mt-3">{{ $subscriptions->links() }}</div></x-card>
@endsection
