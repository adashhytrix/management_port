@extends('layouts.institute-admin')
@section('title', 'Memberships')
@section('content')
<p class="eyebrow mb-2">Institute workspace</p>
<h1 class="h2 fw-bold">Memberships</h1>
<p class="text-muted-portal mb-4">Assign plans and review membership dates.</p>
<livewire:institute-admin.manage-memberships />
@endsection
