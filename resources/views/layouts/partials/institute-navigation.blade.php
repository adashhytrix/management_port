@php
    $section = request()->query('section');
    $pendingFees = request()->query('filter') === 'outstanding';
    $memberLabel = auth()->user()->institute->memberLabel();
    $menu = [
        Str::singular($memberLabel).' Management' => [
            [$memberLabel, 'person-vcard', route('institute-admin.students'), request()->routeIs('institute-admin.students')],
            ['Courses', 'book', route('institute-admin.courses'), request()->routeIs('institute-admin.courses')],
            ['Batches', 'collection', route('institute-admin.batches'), request()->routeIs('institute-admin.batches')],
            ['Membership Plans', 'card-list', route('institute-admin.membership-plans'), request()->routeIs('institute-admin.membership-plans')],
            ['Memberships', 'card-checklist', route('institute-admin.memberships'), request()->routeIs('institute-admin.memberships')],
            ['ID Cards & Receipts', 'printer', route('documents.index'), request()->routeIs('documents.*') && $section !== 'payments'],
        ],
        'Fees Management' => [
            ['Collect Fees', 'wallet2', route('institute-admin.fees').'#fee-balances', request()->routeIs('institute-admin.fees') && ! $pendingFees],
            ['Fee History', 'receipt', route('documents.index', ['section' => 'payments']).'#payment-receipts', request()->routeIs('documents.*') && $section === 'payments'],
            ['Pending Fees', 'hourglass-split', route('institute-admin.fees', ['filter' => 'outstanding']).'#fee-balances', request()->routeIs('institute-admin.fees') && $pendingFees],
            ['Fee Structures', 'tags', route('institute-admin.fee-structures'), request()->routeIs('institute-admin.fee-structures')],
        ],
        'Attendance' => [
            ['Daily Attendance', 'calendar-check', route('institute-admin.attendance').'#daily-attendance', request()->routeIs('institute-admin.attendance') && ! in_array($section, ['attendance-report', 'reports-attendance'], true)],
        ],
        'Communication' => [
            ['WhatsApp Reminders', 'chat-dots', route('institute-admin.whatsapp-reminders').'#reminder-schedule', request()->routeIs('institute-admin.whatsapp-reminders') && $section !== 'templates'],
            ['Message Templates', 'chat-square-text', route('institute-admin.whatsapp-reminders', ['section' => 'templates']).'#message-templates', request()->routeIs('institute-admin.whatsapp-reminders') && $section === 'templates'],
        ],
        'Reports' => [
            [Str::singular($memberLabel).' Reports', 'people', route('reports.institute', ['section' => 'students']).'#student-report', request()->routeIs('reports.institute') && $section !== 'fees'],
            ['Fee Reports', 'bar-chart', route('reports.institute', ['section' => 'fees']).'#fee-report', request()->routeIs('reports.institute') && $section === 'fees'],
            ['Attendance Reports', 'clipboard-data', route('institute-admin.attendance', ['section' => 'reports-attendance']).'#monthly-attendance', request()->routeIs('institute-admin.attendance') && $section === 'reports-attendance'],
        ],
        'Settings' => [
            ['Profile', 'building', route('institute-admin.profile'), request()->routeIs('institute-admin.profile')],
            ['Institute Settings', 'gear', route('institute-admin.settings'), request()->routeIs('institute-admin.settings')],
            ['Users & Roles', 'person-gear', route('institute-admin.staff'), request()->routeIs('institute-admin.staff')],
            ['Subscription', 'credit-card', route('institute-admin.subscription'), request()->routeIs('institute-admin.subscription')],
        ],
    ];
@endphp
<a class="nav-link {{ request()->routeIs('institute-admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('institute-admin.dashboard')) aria-current="page" @endif href="{{ route('institute-admin.dashboard') }}"><i class="bi bi-columns-gap" aria-hidden="true"></i> Dashboard</a>
@foreach ($menu as $heading => $items)
    @php
        $groupId = 'sidebar-'.str($heading)->slug();
        $hasActiveItem = collect($items)->contains(fn ($item) => $item[3]);
        $collapsible = in_array($heading, ['Fees Management', 'Communication', 'Reports', 'Settings'], true);
    @endphp
    @if ($collapsible)
        <button class="sidebar-section-toggle sidebar-caption sidebar-group" type="button" data-sidebar-section="{{ $groupId }}" data-bs-toggle="collapse" data-bs-target="#{{ $groupId }}" aria-controls="{{ $groupId }}" aria-expanded="{{ $hasActiveItem ? 'true' : 'false' }}">
            <span>{{ $heading }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="collapse {{ $hasActiveItem ? 'show' : '' }}" id="{{ $groupId }}" data-sidebar-section-panel>
    @else
        <h2 class="sidebar-caption sidebar-group">{{ $heading }}</h2>
        <div>
    @endif
        @foreach ($items as [$label, $icon, $url, $active])
            <a class="nav-link {{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif href="{{ $url }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }}</a>
        @endforeach
    </div>
@endforeach
