@extends('layouts.institute-admin')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div><p class="eyebrow mb-2">Institute workspace</p><h1 class="h2 fw-bold mb-2">{{ auth()->user()->institute->name }}</h1><p class="text-muted-portal mb-0">Welcome back, {{ auth()->user()->name }}. Here's your team at a glance.</p></div>
    <a class="btn btn-primary" href="{{ route('institute-admin.staff') }}"><i class="bi bi-people me-2" aria-hidden="true"></i>Manage staff</a>
</div>
<div class="row g-3 g-xl-4 dashboard-stats">
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Total staff" :value="$metrics['staff']" icon="people" detail="All staff accounts" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Active staff" :value="$metrics['active_staff']" icon="person-check" tone="green" detail="Currently active staff accounts" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Inactive staff" :value="$metrics['inactive_staff']" icon="person-dash" tone="orange" detail="Currently inactive staff accounts" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Institute users" :value="$metrics['users']" icon="person-badge" tone="purple" detail="All roles in your institute" /></div>
</div>
<div class="row g-3 g-xl-4 mt-1">
    <div class="col-xl-8"><x-dashboard-trend title="Staff accounts created" :description="'New staff accounts created each month. Timezone: '.$dashboardTimezone" :trend="$trend" series="Staff" /></div>
    <div class="col-xl-4"><x-dashboard-status title="Staff status" description="Current status of your staff accounts." :counts="$statusCounts" :labels="['Active', 'Inactive']" /></div>
</div>
<section class="dashboard-panel mt-4" aria-labelledby="recent-staff-title">
    <div class="dashboard-panel-header"><div><h2 class="h5 fw-bold mb-1" id="recent-staff-title">Recent staff</h2><p class="small text-muted-portal mb-0">The five most recently created staff accounts.</p></div><a class="small fw-semibold" href="{{ route('institute-admin.staff') }}">View all <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a></div>
    <x-table class="dashboard-table">
        <thead><tr><th scope="col">Name</th><th scope="col">Status</th><th scope="col">Created</th></tr></thead>
        <tbody>
            @forelse ($recentStaff as $staff)
                <tr><td class="fw-semibold">{{ $staff->name }}</td><td><span class="dashboard-status {{ $staff->is_active ? 'is-active' : 'is-inactive' }}">{{ $staff->is_active ? 'Active' : 'Inactive' }}</span></td><td class="text-muted-portal">{{ $staff->created_at->copy()->setTimezone($dashboardTimezone)->format('M j, Y') }}</td></tr>
            @empty
                <tr><td colspan="3" class="text-muted-portal py-4">No staff accounts yet. Add your first team member from the Staff page.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</section>
@endsection
