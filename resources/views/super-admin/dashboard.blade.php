@extends('layouts.super-admin')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div><p class="eyebrow mb-2">Platform overview</p><h1 class="h2 fw-bold mb-2">Super Admin Dashboard</h1><p class="text-muted-portal mb-0">Welcome back, {{ auth()->user()->displayName() }}. Here's your platform at a glance.</p></div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="{{ route('super-admin.institutes', ['create' => 1]) }}"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Add Institute</a>
        <a class="btn btn-outline-primary" href="{{ route('super-admin.inquiries') }}"><i class="bi bi-envelope me-2" aria-hidden="true"></i>View inquiries</a>
    </div>
</div>
@if ($metrics['institutes'] === 0)
    <section class="setup-checklist mb-4" aria-labelledby="setup-checklist-title">
        <div class="setup-checklist-intro"><span class="setup-checklist-icon"><i class="bi bi-list-check" aria-hidden="true"></i></span><div><p class="eyebrow mb-1">First-time setup</p><h2 class="h5 fw-bold mb-0" id="setup-checklist-title">Launch your platform</h2></div></div>
        <ol class="setup-checklist-steps">
            <li><a href="{{ route('super-admin.saas-plans') }}"><span>1</span>Create SaaS plans<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
            <li><a href="{{ route('super-admin.institutes', ['create' => 1]) }}"><span>2</span>Add a test institute<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
            <li><a href="{{ route('docs') }}#email-smtp-setup"><span>3</span>Configure email/SMTP alerts<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
        </ol>
    </section>
@endif
<div class="row g-3 g-xl-4 dashboard-stats">
    <div class="col-sm-6 col-xl"><x-dashboard-stat label="Total institutes" :value="$metrics['institutes']" icon="buildings" :detail="$kpiDetails['institutes']" :href="route('super-admin.institutes')" /></div>
    <div class="col-sm-6 col-xl"><x-dashboard-stat label="Active institutes" :value="$metrics['active_institutes']" icon="building-check" tone="green" :detail="$kpiDetails['active_institutes']" :href="route('super-admin.institutes', ['status' => 'active'])" /></div>
    <div class="col-sm-6 col-xl"><x-dashboard-stat label="Registered users" :value="$metrics['users']" icon="people" tone="purple" :detail="$kpiDetails['users']" /></div>
    <div class="col-sm-6 col-xl"><x-dashboard-stat label="Contact inquiries" :value="$metrics['inquiries']" icon="chat-left-text" tone="orange" :detail="$kpiDetails['inquiries']" :href="route('super-admin.inquiries')" /></div>
    <div class="col-sm-6 col-xl"><x-dashboard-stat label="Active subscriptions" :value="$metrics['active_subscriptions']" icon="credit-card" tone="green" :detail="$kpiDetails['active_subscriptions']" :href="route('super-admin.subscriptions')" /></div>
</div>
<div class="row g-3 g-xl-4 mt-1">
    <div class="col-xl-8"><x-dashboard-trend title="Institute registrations" description="New institutes created each month." :trend="$trend" series="Institutes" empty-title="No registrations yet" empty-help="New institutes will appear here once created." :empty-action="route('super-admin.institutes', ['create' => 1])" empty-action-label="Create first institute" /></div>
    <div class="col-xl-4"><x-dashboard-status title="Institute status" description="Current status of all institutes." :counts="$statusCounts" :labels="['Active', 'Inactive']" empty-title="No institutes yet" empty-help="Create an institute to start tracking its access status." :empty-action="route('super-admin.institutes', ['create' => 1])" empty-action-label="Create first institute" /></div>
</div>
<div class="row g-3 g-xl-4 mt-4">
<div class="col-xl-7"><section class="dashboard-panel h-100" aria-labelledby="recent-institutes-title">
    <div class="dashboard-panel-header"><div><h2 class="h5 fw-bold mb-1" id="recent-institutes-title">Recent institutes</h2><p class="small text-muted-portal mb-0">The latest workspaces and billing state.</p></div><a class="small fw-semibold" href="{{ route('super-admin.institutes') }}">View all</a></div>
    <x-table class="dashboard-table">
        <thead><tr><th scope="col">Institute</th><th scope="col">Vertical</th><th scope="col">Plan</th><th scope="col">Status</th><th scope="col">Created</th><th scope="col"><span class="visually-hidden">Manage</span></th></tr></thead>
        <tbody>
            @forelse ($recentInstitutes as $institute)
                <tr><td class="fw-semibold">{{ $institute->name }}</td><td>{{ $institute->type?->label() ?? 'Not set' }}</td><td>{{ $institute->saasSubscriptions->first()?->plan?->name ?? 'No plan' }}</td><td><span class="dashboard-status {{ $institute->is_active ? 'is-active' : 'is-inactive' }}">{{ $institute->is_active ? 'Active' : 'Inactive' }}</span></td><td class="text-muted-portal">{{ $institute->created_at->format('M j, Y') }}</td><td><a class="small fw-semibold" href="{{ route('super-admin.institutes', ['highlight' => $institute->id]) }}#institute-{{ $institute->id }}">Manage</a></td></tr>
            @empty
                <tr><td colspan="6" class="text-muted-portal py-4">No institutes have registered yet.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</section></div>
<div class="col-xl-5"><section class="dashboard-panel h-100" aria-labelledby="recent-inquiries-title">
    <div class="dashboard-panel-header"><div><h2 class="h5 fw-bold mb-1" id="recent-inquiries-title">Recent inquiries</h2><p class="small text-muted-portal mb-0">Latest prospective customer messages.</p></div><a class="small fw-semibold" href="{{ route('super-admin.inquiries') }}">View all</a></div>
    <x-table class="dashboard-table">
        <thead><tr><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Date</th><th scope="col">Status</th></tr></thead>
        <tbody>
            @forelse ($recentInquiries as $inquiry)
                <tr><td><div class="fw-semibold">{{ $inquiry->name }}</div><div class="small text-muted-portal">{{ $inquiry->email }}</div></td><td>{{ Str::limit($inquiry->subject, 28) }}</td><td class="text-muted-portal">{{ $inquiry->created_at->format('M j') }}</td><td><span class="badge {{ $inquiry->status === 'contacted' ? 'text-bg-success' : 'text-bg-primary' }}">{{ $inquiry->status === 'contacted' ? 'Contacted' : 'New' }}</span></td></tr>
            @empty
                <tr><td colspan="4" class="text-muted-portal py-4">No inquiries yet.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</section></div>
</div>
@endsection
