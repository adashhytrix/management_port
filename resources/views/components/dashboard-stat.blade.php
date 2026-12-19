@props(['label', 'value', 'icon', 'detail', 'tone' => 'blue'])
<div class="dashboard-stat h-100">
    <div class="d-flex justify-content-between align-items-start gap-3">
        <div><div class="dashboard-stat-label">{{ $label }}</div><div class="dashboard-stat-value">{{ number_format($value) }}</div></div>
        <span class="dashboard-stat-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
    </div>
    <div class="dashboard-stat-detail">{{ $detail }}</div>
</div>
