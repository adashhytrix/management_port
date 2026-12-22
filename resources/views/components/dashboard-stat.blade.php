@props(['label', 'value', 'icon', 'detail', 'tone' => 'blue', 'href' => null, 'display' => null])
@if ($href)
    <a class="dashboard-stat dashboard-stat-link h-100" href="{{ $href }}">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div><div class="dashboard-stat-label">{{ $label }}</div><div class="dashboard-stat-value">{{ $display ?? number_format($value) }}</div></div>
            <span class="dashboard-stat-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
        </div>
        <div class="dashboard-stat-detail">{{ $detail }}</div>
    </a>
@else
    <div class="dashboard-stat h-100">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div><div class="dashboard-stat-label">{{ $label }}</div><div class="dashboard-stat-value">{{ $display ?? number_format($value) }}</div></div>
            <span class="dashboard-stat-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
        </div>
        <div class="dashboard-stat-detail">{{ $detail }}</div>
    </div>
@endif
