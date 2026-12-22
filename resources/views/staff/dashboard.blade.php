@extends('layouts.staff')
@section('title', 'Dashboard')
@section('content')
<p class="eyebrow mb-2">Staff workspace</p><h1 class="h2 fw-bold">{{ auth()->user()->institute->name }}</h1>
<p class="text-muted-portal mb-4">Welcome, {{ auth()->user()->displayName() }}.</p>
<livewire:workspace-welcome title="Your workspace" message="Use Attendance to mark daily attendance and view monthly reports." />
@endsection
