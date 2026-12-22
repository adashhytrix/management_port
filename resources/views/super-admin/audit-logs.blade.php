@extends('layouts.super-admin')
@section('title', 'Audit logs')
@section('content')
<p class="eyebrow mb-2">System</p><h1 class="h2 fw-bold">Activity &amp; audit logs</h1><p class="text-muted-portal mb-4">Recent security-sensitive and operational changes across the platform.</p>
<x-card title="Recent activity"><x-table><thead><tr><th>Event</th><th>Actor</th><th>Entity</th><th>Time</th></tr></thead><tbody>
@forelse ($logs as $log)
    <tr><td class="fw-semibold">{{ $log->event }}</td><td>{{ $log->actor?->displayName() ?? 'System' }}</td><td>{{ class_basename($log->entity_type) }}{{ $log->entity_id ? ' #'.$log->entity_id : '' }}</td><td>{{ $log->created_at?->format('M j, Y H:i') }}</td></tr>
@empty
    <tr><td colspan="4" class="text-muted-portal py-4">No audited activity yet.</td></tr>
@endforelse
</tbody></x-table><div class="mt-3">{{ $logs->links() }}</div></x-card>
@endsection
