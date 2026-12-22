@extends('layouts.super-admin')
@section('title', 'Users')
@section('content')
<p class="eyebrow mb-2">Core</p><h1 class="h2 fw-bold">Users</h1><p class="text-muted-portal mb-4">Platform-wide accounts, roles, and workspace assignments.</p>
<x-card title="Registered users"><x-table><thead><tr><th>User</th><th>Role</th><th>Institute</th><th>Status</th></tr></thead><tbody>
@forelse ($users as $user)
    <tr><td><div class="fw-semibold">{{ $user->displayName() }}</div><div class="small text-muted-portal">{{ $user->email }}</div></td><td>{{ $user->role?->name ?? 'No role' }}</td><td>{{ $user->institute?->name ?? 'Platform' }}</td><td><span class="badge {{ $user->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td></tr>
@empty
    <tr><td colspan="4" class="text-muted-portal py-4">No users registered yet.</td></tr>
@endforelse
</tbody></x-table><div class="mt-3">{{ $users->links() }}</div></x-card>
@endsection
