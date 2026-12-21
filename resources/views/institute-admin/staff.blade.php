@extends('layouts.institute-admin')
@section('title', 'Staff')
@section('content')
<p class="eyebrow mb-2">Institute workspace</p>
<h1 class="h2 fw-bold">Staff</h1>
<p class="text-muted-portal mb-4">Manage staff accounts for {{ auth()->user()->institute->name }}. Roles are predefined and cannot be customized here.</p>
<livewire:institute-admin.manage-staff />
@endsection
