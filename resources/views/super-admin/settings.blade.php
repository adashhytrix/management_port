@extends('layouts.super-admin')
@section('title', 'Settings')
@section('content')
<p class="eyebrow mb-2">System</p><h1 class="h2 fw-bold">Platform settings</h1><p class="text-muted-portal mb-4">Manage branding and integrations. Secrets are encrypted and never shown after saving.</p>
<livewire:super-admin.manage-platform-settings />
@endsection
