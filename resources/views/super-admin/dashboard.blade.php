@extends('layouts.super-admin')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div><p class="eyebrow mb-2">Platform overview</p><h1 class="h2 fw-bold mb-2">Super Admin Dashboard</h1><p class="text-muted-portal mb-0">Welcome back, {{ auth()->user()->name }}. Here's your platform at a glance.</p></div>
    <a class="btn btn-outline-primary" href="{{ route('super-admin.inquiries') }}"><i class="bi bi-envelope me-2" aria-hidden="true"></i>View inquiries</a>
</div>
<div class="row g-3 g-xl-4 dashboard-stats">
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Total institutes" :value="$metrics['institutes']" icon="buildings" detail="All registered institutes" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Active institutes" :value="$metrics['active_institutes']" icon="building-check" tone="green" detail="Institutes currently active" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Registered users" :value="$metrics['users']" icon="people" tone="purple" detail="Across all roles" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Contact inquiries" :value="$metrics['inquiries']" icon="chat-left-text" tone="orange" detail="All messages received" /></div>
</div>
<div class="row g-3 g-xl-4 mt-1">
    <div class="col-xl-8"><x-dashboard-trend title="Institute registrations" description="New institutes created each month." :trend="$trend" series="Institutes" /></div>
    <div class="col-xl-4"><x-dashboard-status title="Institute status" description="Current status of all institutes." :counts="$statusCounts" :labels="['Active', 'Inactive']" /></div>
</div>
<section class="dashboard-panel mt-4" aria-labelledby="recent-institutes-title">
    <div class="dashboard-panel-header"><div><h2 class="h5 fw-bold mb-1" id="recent-institutes-title">Recent institutes</h2><p class="small text-muted-portal mb-0">The five most recently created workspaces.</p></div></div>
    <x-table class="dashboard-table">
        <thead><tr><th scope="col">Institute</th><th scope="col">Status</th><th scope="col">Created</th></tr></thead>
        <tbody>
            @forelse ($recentInstitutes as $institute)
                <tr><td class="fw-semibold">{{ $institute->name }}</td><td><span class="dashboard-status {{ $institute->is_active ? 'is-active' : 'is-inactive' }}">{{ $institute->is_active ? 'Active' : 'Inactive' }}</span></td><td class="text-muted-portal">{{ $institute->created_at->format('M j, Y') }}</td></tr>
            @empty
                <tr><td colspan="3" class="text-muted-portal py-4">No institutes have registered yet.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</section>
@endsection
