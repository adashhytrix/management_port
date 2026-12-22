@extends('layouts.institute-admin')
@section('title', 'Staff')
@section('content')
<p class="eyebrow mb-2">Institute workspace</p>
<h1 class="h2 fw-bold">Staff</h1>
<p class="text-muted-portal mb-4">Manage staff accounts for {{ auth()->user()->institute->name }}. Roles are predefined and cannot be customized here.</p>
@php
    $staff = \App\Models\User::query()->where('institute_id', auth()->user()->institute_id)
        ->whereHas('role', fn ($query) => $query->where('slug', 'staff'));
@endphp
<div class="row g-3 mb-4">
    <div class="col-sm-4"><x-dashboard-stat label="Total staff" :value="(clone $staff)->count()" icon="people" detail="All staff accounts" /></div>
    <div class="col-sm-4"><x-dashboard-stat label="Active staff" :value="(clone $staff)->where('is_active', true)->count()" icon="person-check" tone="green" detail="Currently available" /></div>
    <div class="col-sm-4"><x-dashboard-stat label="Inactive staff" :value="(clone $staff)->where('is_active', false)->count()" icon="person-dash" tone="orange" detail="Access removed" /></div>
</div>
<livewire:institute-admin.manage-staff />
@endsection
