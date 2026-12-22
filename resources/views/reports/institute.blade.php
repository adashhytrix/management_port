@extends(auth()->user()->canAccessArea('staff') ? 'layouts.staff' : 'layouts.institute-admin')
@section('title', 'Institute reports')
@section('content')
<p class="eyebrow mb-2">Institute analytics</p>
<h1 class="h2 fw-bold">Reports</h1>
<p class="text-muted-portal">As of {{ $today }} in {{ $institute->timezone ?? config('app.timezone') }}.</p>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3 sidebar-anchor" id="student-report"><x-card :title="auth()->user()->institute->memberLabel()"><p class="h3 mb-0">{{ $students }}</p><small>Active records</small></x-card></div>
    <div class="col-sm-6 col-xl-3"><x-card title="Staff"><p class="h3 mb-0">{{ $staff }}</p><small>{{ $activeStaff }} active</small></x-card></div>
    <div class="col-sm-6 col-xl-3"><x-card title="Active memberships"><p class="h3 mb-0">{{ $memberships }}</p><small>Current assignments for active students</small></x-card></div>
    <div class="col-sm-6 col-xl-3"><x-card :title="'Attendance '.$month"><p class="mb-1">Present: {{ $attendance['present'] ?? 0 }}</p><p class="mb-1">Absent: {{ $attendance['absent'] ?? 0 }}</p><p class="mb-0">Leave: {{ $attendance['leave'] ?? 0 }}</p></x-card></div>
</div>
<x-card title="Lifetime fees by currency" id="fee-report" class="sidebar-anchor">
    <p class="small text-muted-portal">Current non-voided payment records and outstanding fee balances, including deleted students. Amounts in different currencies are never combined. Voided payments and fees are excluded; collections are not bank reconciliation.</p>
    <x-table><thead><tr><th scope="col">Currency</th><th scope="col">Collected</th><th scope="col">Outstanding</th></tr></thead><tbody>
        @forelse ($finance as $currency => $amounts)
            <tr><td>{{ $currency }}</td><td>{{ \App\Support\Money::format($amounts['collected']) }}</td><td>{{ \App\Support\Money::format($amounts['outstanding']) }}</td></tr>
        @empty <tr><td colspan="3">No fee records yet.</td></tr> @endforelse
    </tbody></x-table>
</x-card>
@endsection
