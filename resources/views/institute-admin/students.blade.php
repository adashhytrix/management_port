@extends('layouts.institute-admin')
@section('title', 'Students / members')
@section('content')
<p class="eyebrow mb-2">Institute workspace</p>
<h1 class="h2 fw-bold">Students / members</h1>
<p class="text-muted-portal mb-4">Manage records for {{ auth()->user()->institute->name }}.</p>
<livewire:institute-admin.manage-students />
@endsection
