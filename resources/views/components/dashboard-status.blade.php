@props(['title', 'description', 'counts', 'labels', 'emptyTitle' => 'No records yet', 'emptyHelp' => null, 'emptyAction' => null, 'emptyActionLabel' => null])
<section class="dashboard-panel h-100" aria-labelledby="status-title">
    <div class="dashboard-panel-header"><div><h2 class="h5 fw-bold mb-1" id="status-title">{{ $title }}</h2><p class="text-muted-portal small mb-0">{{ $description }}</p></div></div>
    @if (array_sum($counts) > 0)
        <div class="dashboard-doughnut"><canvas data-dashboard-chart="status" data-labels="{{ json_encode($labels, JSON_THROW_ON_ERROR) }}" data-values="{{ json_encode($counts, JSON_THROW_ON_ERROR) }}" aria-hidden="true"></canvas></div>
    @else
        <div class="dashboard-empty-chart"><i class="bi bi-pie-chart" aria-hidden="true"></i><strong class="text-body">{{ $emptyTitle }}</strong>@if ($emptyHelp)<small class="dashboard-empty-help">{{ $emptyHelp }}</small>@endif @if ($emptyAction && $emptyActionLabel)<a class="btn btn-sm btn-primary mt-2" href="{{ $emptyAction }}">{{ $emptyActionLabel }}</a>@endif</div>
    @endif
    <ul class="dashboard-legend list-unstyled mb-0">
        @foreach ($labels as $index => $label)<li><span><i class="legend-dot {{ $index === 0 ? 'is-active' : 'is-inactive' }}" aria-hidden="true"></i>{{ $label }}</span><strong>{{ number_format($counts[$index]) }}</strong></li>@endforeach
    </ul>
</section>
