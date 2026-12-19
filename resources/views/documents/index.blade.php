@extends(auth()->user()->canAccessArea('staff') ? 'layouts.staff' : 'layouts.institute-admin')
@section('title', 'ID cards & receipts')
@section('content')
<p class="eyebrow mb-2">Institute documents</p>
<h1 class="h2 fw-bold mb-4">ID cards &amp; receipts</h1>
<livewire:documents />
@endsection
