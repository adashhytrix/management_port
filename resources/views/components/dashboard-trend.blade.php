@props(['title', 'description', 'trend', 'series'])
<section class="dashboard-panel h-100" aria-labelledby="trend-title">
    <div class="dashboard-panel-header"><div><h2 class="h5 fw-bold mb-1" id="trend-title">{{ $title }}</h2><p class="text-muted-portal small mb-0">{{ $description }}</p></div><span class="dashboard-period">Last 6 months</span></div>
    <div class="dashboard-chart"><canvas data-dashboard-chart="trend" data-labels="{{ json_encode($trend['labels'], JSON_THROW_ON_ERROR) }}" data-values="{{ json_encode($trend['values'], JSON_THROW_ON_ERROR) }}" data-series="{{ $series }}" aria-hidden="true"></canvas></div>
    <details class="dashboard-data">
        <summary>View monthly data</summary>
        <div class="table-responsive mt-2"><table class="table table-sm mb-0"><thead><tr><th scope="col">Month</th><th scope="col">{{ $series }}</th></tr></thead><tbody>@foreach ($trend['labels'] as $index => $label)<tr><td>{{ $label }}</td><td>{{ $trend['values'][$index] }}</td></tr>@endforeach</tbody></table></div>
    </details>
</section>
