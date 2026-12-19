@props(['title' => null])
<div {{ $attributes->class(['card', 'portal-card']) }}><div class="card-body p-4">
    @if ($title)<h2 class="h5 fw-bold mb-3">{{ $title }}</h2>@endif
    {{ $slot }}
</div></div>
