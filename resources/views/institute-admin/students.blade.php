@extends('layouts.institute-admin')
@section('title', auth()->user()->institute->memberLabel())
@section('content')
<p class="eyebrow mb-2">Institute workspace</p>
@php($memberLabel = auth()->user()->institute->memberLabel())
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><h1 class="h2 fw-bold mb-2">{{ $memberLabel }}</h1><p class="text-muted-portal mb-0">Manage records for {{ auth()->user()->institute->displayName() }}.</p></div><a class="btn btn-primary" href="{{ route('institute-admin.students', ['create' => 1]) }}#student-form"><i class="bi bi-person-plus me-2" aria-hidden="true"></i>Add {{ Str::singular($memberLabel) }}</a></div>
<livewire:institute-admin.manage-students />
@endsection
