@extends('layouts.public', ['title' => 'A better workspace'])
@section('content')
<section class="hero home-hero">
    <div class="container">
        <div class="row align-items-center gx-4 gy-5">
            <div class="col-lg-6">
                <span class="hero-pill"><i class="bi bi-stars me-2" aria-hidden="true"></i>Built for organizations like yours</span>
                <h1 class="display-3 fw-bold hero-title mt-4 mb-4">More room to <span>focus on what matters.</span></h1>
                <p class="lead text-muted-portal hero-copy mb-4">A clear, connected workspace for coaching centers, schools, libraries, and gyms. Start with the essentials and grow from there.</p>
                <div class="d-flex flex-wrap gap-3">
                    @guest <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">Create your workspace <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a> @endguest
                    <a href="{{ route('features') }}" class="btn btn-outline-dark btn-lg px-4">Explore features</a>
                </div>
                <p class="small text-muted-portal mt-4 mb-0"><i class="bi bi-check-circle-fill text-success me-2" aria-hidden="true"></i>Designed around your institute</p>
            </div>
            <div class="col-lg-6">
                <div class="workspace-preview" aria-label="Illustration of the institute workspace">
                    <div class="preview-top"><span class="preview-dots"><i></i><i></i><i></i></span><span>YOUR WORKSPACE</span><i class="bi bi-three-dots" aria-hidden="true"></i></div>
                    <div class="preview-body">
                        <div class="preview-sidebar"><span class="preview-logo"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span><span class="preview-menu active"><i class="bi bi-grid" aria-hidden="true"></i></span><span class="preview-menu"><i class="bi bi-people" aria-hidden="true"></i></span><span class="preview-menu"><i class="bi bi-gear" aria-hidden="true"></i></span></div>
                        <div class="preview-content">
                            <div class="d-flex justify-content-between align-items-start gap-2"><div><div class="preview-label">YOUR INSTITUTE</div><div class="h5 fw-bold mt-2 mb-1">Welcome back</div><div class="small text-muted-portal">Your workspace, all in one place.</div></div><span class="preview-avatar"><i class="bi bi-person" aria-hidden="true"></i></span></div>
                            <div class="preview-tiles"><div><i class="bi bi-building text-primary" aria-hidden="true"></i><strong>One workspace</strong><small>For your institute</small></div><div><i class="bi bi-person-check text-success" aria-hidden="true"></i><strong>Clear roles</strong><small>For your team</small></div></div>
                            <div class="preview-panel"><div class="d-flex justify-content-between"><strong>Ready to grow</strong><span class="small text-primary">Your next steps</span></div><div class="preview-line long"></div><div class="preview-line medium"></div><div class="preview-line short"></div></div>
                        </div>
                    </div>
                </div>
                <p class="small text-muted-portal text-center mt-3 mb-0">Illustrative workspace preview</p>
            </div>
        </div>
    </div>
</section>
<section class="audience-strip"><div class="container"><div class="row align-items-center g-3"><div class="col-lg-3"><p class="eyebrow mb-0">Made for your kind of work</p></div><div class="col-lg-9"><div class="audience-list"><span><i class="bi bi-mortarboard" aria-hidden="true"></i> Coaching</span><span><i class="bi bi-backpack" aria-hidden="true"></i> Schools</span><span><i class="bi bi-bookshelf" aria-hidden="true"></i> Libraries</span><span><i class="bi bi-activity" aria-hidden="true"></i> Gyms</span></div></div></div></div></section>
<section class="section-space bg-white"><div class="container">
    <div class="row align-items-end mb-4 g-3"><div class="col-lg-7"><p class="eyebrow">A foundation that makes sense</p><h2 class="display-6 fw-bold section-title mb-0">Less complexity.<br>More clarity.</h2></div><div class="col-lg-5"><p class="text-muted-portal mb-0">Keep your institute and your team in an organized space, with a foundation built to support what's next.</p></div></div>
    <div class="row g-4 mt-2">
        @foreach ([['building', 'A space of your own', 'Create a dedicated workspace for your institute and its people.'], ['person-lock', 'The right access', 'Give institute administrators and staff their own role-based areas.'], ['layers', 'Built to evolve', 'Start with account essentials. More management tools are planned for later phases.']] as [$icon, $title, $description])
            <div class="col-md-4"><div class="card portal-card feature-card h-100 p-4"><span class="feature-icon mb-4"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><h3 class="h5 fw-bold">{{ $title }}</h3><p class="text-muted-portal mb-0">{{ $description }}</p></div></div>
        @endforeach
    </div>
    <a href="{{ route('features') }}" class="d-inline-flex align-items-center gap-2 fw-semibold mt-4">See what's available <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</div></section>
<section class="section-space"><div class="container"><div class="cta-panel p-4 p-md-5 d-lg-flex align-items-center justify-content-between gap-4"><div><p class="eyebrow text-white-50">A better place to begin</p><h2 class="h1 fw-bold text-white mb-2">Ready to make space for more?</h2><p class="text-white-50 mb-0">Create your institute workspace or get in touch with us.</p></div><div class="d-flex flex-wrap gap-3 mt-4 mt-lg-0">@guest <a class="btn btn-light px-4 py-2 fw-semibold" href="{{ route('register') }}">Get started</a> @endguest <a class="btn btn-outline-light px-4 py-2" href="{{ route('contact') }}">Contact us</a></div></div></div></section>
@endsection
