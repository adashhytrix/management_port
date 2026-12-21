@extends(auth()->user()->canAccessArea('staff') ? 'layouts.staff' : 'layouts.institute-admin')
@section('title', 'Attendance')
@section('content')
<p class="eyebrow mb-2">Institute workspace</p>
<h1 class="h2 fw-bold">Attendance</h1>
<p class="text-muted-portal mb-4">Mark daily attendance and review monthly totals.</p>
<div id="daily-attendance" class="sidebar-anchor"><livewire:attendance.daily-attendance /></div>
<div id="monthly-attendance" class="sidebar-anchor"><livewire:attendance.monthly-attendance-report /></div>
@endsection
