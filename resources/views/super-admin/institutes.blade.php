@extends('layouts.super-admin')
@section('title', 'Institutes')
@section('content')
<p class="eyebrow mb-2">Platform overview</p><h1 class="h2 fw-bold">Institutes</h1>
<p class="text-muted-portal mb-4">View registered institutes and manage their access.</p>
<livewire:super-admin.manage-institutes />
@endsection
