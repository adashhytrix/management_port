@extends('layouts.institute-admin')
@section('title', 'Dashboard')
@section('content')
@php($memberLabel = auth()->user()->institute->memberLabel())
<div class="dashboard-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div><p class="eyebrow mb-2">Institute workspace</p><h1 class="h2 fw-bold mb-2">{{ auth()->user()->institute->displayName() }}</h1><p class="text-muted-portal mb-0">Welcome back, {{ auth()->user()->displayName() }}. Here's today's operation at a glance.</p></div>
    <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('institute-admin.students', ['create' => 1]) }}"><i class="bi bi-person-plus me-2" aria-hidden="true"></i>Add {{ Str::singular($memberLabel) }}</a><a class="btn btn-primary" href="{{ route('institute-admin.attendance') }}"><i class="bi bi-calendar-check me-2" aria-hidden="true"></i>Mark attendance</a></div>
</div>
@unless ($setupComplete)
    <section class="setup-checklist mb-4" aria-labelledby="institute-setup-title">
        <div class="setup-checklist-intro">
            <span class="setup-checklist-icon"><i class="bi bi-rocket-takeoff" aria-hidden="true"></i></span>
            <div><p class="eyebrow mb-1">Quick start</p><h2 class="h5 fw-bold mb-0" id="institute-setup-title">Set up your workspace</h2><p class="small text-muted-portal mb-0">{{ count(array_filter($setupSteps)) }} of 3 steps complete</p></div>
        </div>
        <ol class="setup-checklist-steps">
            <li><a href="{{ route('institute-admin.settings') }}" class="{{ $setupSteps['settings'] ? 'is-complete' : '' }}"><span>@if($setupSteps['settings'])<i class="bi bi-check" aria-hidden="true"></i>@else 1 @endif</span>Set currency, logo &amp; timezone<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
            <li><a href="{{ route('institute-admin.courses') }}" class="{{ $setupSteps['programs'] ? 'is-complete' : '' }}"><span>@if($setupSteps['programs'])<i class="bi bi-check" aria-hidden="true"></i>@else 2 @endif</span>Create courses, batches &amp; plans<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
            <li><a href="{{ route('institute-admin.students', ['create' => 1]) }}" class="{{ $setupSteps['people'] ? 'is-complete' : '' }}"><span>@if($setupSteps['people'])<i class="bi bi-check" aria-hidden="true"></i>@else 3 @endif</span>Add your first student or staff<i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
        </ol>
    </section>
@endunless
<div class="row g-3 g-xl-4 dashboard-stats">
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat :label="'Active '.$memberLabel" :value="$metrics['students']" icon="people" :detail="'Current '.$memberLabel.' register'" :href="route('institute-admin.students')" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Today's Attendance" :value="$metrics['attendance_today']" icon="calendar2-check" tone="purple" detail="Present records today" :href="route('institute-admin.attendance')" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Fees Collected (This Month)" :value="$metrics['collected_cents']" icon="cash-coin" tone="green" :display="$currency.' '.\App\Support\Money::format($metrics['collected_cents'])" detail="Collected this month" :href="route('institute-admin.fees', ['filter' => 'history'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-dashboard-stat label="Pending Fees" :value="$metrics['pending_fees']" icon="receipt-cutoff" tone="orange" detail="Fee assignments with balances" :href="route('institute-admin.fees', ['filter' => 'outstanding'])" /></div>
</div>
@if ($setupComplete)
<div class="row g-3 g-xl-4 mt-1">
    <div class="col-xl-8"><x-dashboard-trend title="Monthly fee collections" :description="'Payments collected over the last six months in '.$currency.'. Local timezone: '.$timezoneLabel" :trend="$trend" :series="$currency" empty-title="No collections yet" empty-help="Recorded fee payments will appear here by month." :empty-action="route('institute-admin.fees', ['filter' => 'history'])" empty-action-label="Record a payment" /></div>
    <div class="col-xl-4"><x-dashboard-status title="Fee status" description="Open fees by current balance." :counts="$feeStatusCounts" :labels="['Outstanding', 'Settled']" empty-title="No fee activity yet" empty-help="Assign fees to students to track collections." :empty-action="route('institute-admin.fees')" empty-action-label="Manage fees" /></div>
</div>
@endif
<section class="dashboard-panel mt-4" aria-labelledby="outstanding-fees-title">
    <div class="dashboard-panel-header"><div><h2 class="h5 fw-bold mb-1" id="outstanding-fees-title">Pending dues</h2><p class="small text-muted-portal mb-0">Oldest outstanding balances that need follow-up.</p></div><a class="small fw-semibold" href="{{ route('institute-admin.fees', ['filter' => 'outstanding']) }}">View all <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a></div>
    <x-table class="dashboard-table">
        <thead><tr><th scope="col">Student</th><th scope="col">Fee</th><th scope="col">Due</th><th scope="col">Balance</th></tr></thead>
        <tbody>
            @forelse ($recentFees as $fee)
                <tr><td class="fw-semibold">{{ $fee->student?->name ?? 'Deleted student' }}</td><td>{{ $fee->fee_name }}</td><td class="text-muted-portal">{{ $fee->due_on->format('M j, Y') }}</td><td>{{ $fee->currency }} {{ \App\Support\Money::format($fee->amount_cents - (int) ($fee->paid_cents ?? 0)) }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-muted-portal py-4">No outstanding fees. Collections are up to date.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</section>
@endsection
