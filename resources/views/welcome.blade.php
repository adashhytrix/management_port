@extends('layouts.public', ['title' => 'Management for coaching institutes'])
@section('content')
<section class="hero home-hero">
    <div class="container">
        <div class="row align-items-center gx-4 gy-5">
            <div class="col-lg-6">
                <span class="hero-pill"><i class="bi bi-mortarboard me-2" aria-hidden="true"></i>Built for coaching institutes</span>
                <h1 class="display-3 fw-bold hero-title mt-4 mb-4">Replace the spreadsheets. <span>Run your coaching institute in one place.</span></h1>
                <p class="lead text-muted-portal hero-copy mb-4">For coaching institute owners who still track admissions, batches, fees, and attendance across spreadsheets and paper registers. Create your workspace in minutes and bring daily operations into one clear system.</p>
                <div class="d-flex flex-wrap gap-3">
                    @guest <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">Set up my coaching institute <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a> @endguest
                    <a href="{{ route('features') }}" class="btn btn-outline-dark btn-lg px-4">Explore features</a>
                </div>
                <p class="small text-muted-portal mt-4 mb-0"><i class="bi bi-check-circle-fill text-success me-2" aria-hidden="true"></i>Start in minutes with a simple workspace setup</p>
                <div class="migration-promise mt-3"><i class="bi bi-arrow-left-right" aria-hidden="true"></i><span><strong>Bring your register with you.</strong> Import CSV or Excel files, and export your full student register anytime.</span></div>
            </div>
            <div class="col-lg-6">
                <div class="workspace-preview demo-workspace" data-demo-workspace aria-label="Read-only coaching institute demo">
                    <div class="preview-top"><span class="preview-dots"><i></i><i></i><i></i></span><span>READ-ONLY DEMO · APEX ACADEMY</span><span class="demo-live"><i class="bi bi-circle-fill" aria-hidden="true"></i> Sample data</span></div>
                    <div class="demo-role-switcher" role="tablist" aria-label="Choose a demo role">
                        <button class="demo-role active" type="button" role="tab" aria-selected="true" aria-controls="demo-admin" data-demo-role="admin"><i class="bi bi-person-gear" aria-hidden="true"></i> Admin</button>
                        <button class="demo-role" type="button" role="tab" aria-selected="false" aria-controls="demo-staff" data-demo-role="staff"><i class="bi bi-person-video3" aria-hidden="true"></i> Staff / Teacher</button>
                        <button class="demo-role" type="button" role="tab" aria-selected="false" aria-controls="demo-parent" data-demo-role="parent"><i class="bi bi-people" aria-hidden="true"></i> Member / Parent <span class="demo-next">Next Up</span></button>
                    </div>
                    <div class="preview-body">
                        <div class="preview-sidebar"><span class="preview-logo"><img src="{{ config('brand.logo_url', asset(config('brand.logo'))) }}" alt="" width="32" height="32"></span><span class="preview-menu active"><i class="bi bi-grid" aria-hidden="true"></i></span><span class="preview-menu"><i class="bi bi-people" aria-hidden="true"></i></span><span class="preview-menu"><i class="bi bi-gear" aria-hidden="true"></i></span></div>
                        <div class="preview-content demo-view" id="demo-admin" role="tabpanel" data-demo-panel="admin">
                            <div class="d-flex justify-content-between align-items-start gap-2"><div><div class="preview-label">ADMIN OVERVIEW</div><div class="h5 fw-bold mt-2 mb-1">Good morning, Riya</div><div class="small text-muted-portal">Monday · 21 December</div></div><span class="preview-avatar">RA</span></div>
                            <div class="demo-metrics"><div><strong>248</strong><span>Active students</span></div><div><strong>12</strong><span>Batches today</span></div><div><strong>₹46,500</strong><span>Fees collected</span></div></div>
                            <div class="demo-section"><div class="d-flex justify-content-between align-items-center mb-2"><strong>Fee follow-ups</strong><span class="demo-badge">8 due</span></div><div class="demo-row"><span><b>Arjun Mehta</b><small>JEE Advanced · Batch A</small></span><strong>₹4,500</strong></div><div class="demo-row"><span><b>Sana Khan</b><small>NEET Foundation · Batch C</small></span><strong>₹3,000</strong></div></div>
                        </div>
                        <div class="preview-content demo-view" id="demo-staff" role="tabpanel" data-demo-panel="staff" hidden>
                            <div class="d-flex justify-content-between align-items-start gap-2"><div><div class="preview-label">TEACHER WORKSPACE</div><div class="h5 fw-bold mt-2 mb-1">Your batches</div><div class="small text-muted-portal">Attendance and student rosters</div></div><span class="preview-avatar">NS</span></div>
                            <div class="demo-schedule"><span class="demo-time">4:00 PM</span><span><b>JEE Physics · Batch A</b><small>Room 204 · 32 students</small></span><span class="demo-status">Ready</span></div>
                            <div class="demo-schedule"><span class="demo-time">5:30 PM</span><span><b>NEET Physics · Batch C</b><small>Room 207 · 28 students</small></span><span class="demo-status muted">Upcoming</span></div>
                            <div class="demo-attendance"><strong>Attendance saved today</strong><div class="demo-progress"><span style="width: 91%"></span></div><small>31 of 34 students present · 91%</small></div>
                        </div>
                        <div class="preview-content demo-view demo-parent-view" id="demo-parent" role="tabpanel" data-demo-panel="parent" hidden>
                            <div class="preview-label">MEMBER / PARENT PORTAL</div>
                            <span class="demo-upcoming-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
                            <h3 class="h5 fw-bold mt-3">A simpler family view is next.</h3>
                            <p class="text-muted-portal mb-3">Attendance, fee status, receipts, and institute updates for members and parents.</p>
                            <div class="demo-upcoming"><span class="status-chip">Next Up</span><small>Not available in the current workspace</small></div>
                        </div>
                    </div>
                </div>
                <p class="small text-muted-portal text-center mt-3 mb-0"><i class="bi bi-lock me-1" aria-hidden="true"></i> Interactive, read-only demo with realistic sample data</p>
            </div>
        </div>
    </div>
</section>
<section class="audience-strip"><div class="container"><div class="row align-items-center g-3"><div class="col-lg-3"><p class="eyebrow mb-1">Primary workspace</p><span class="audience-primary"><i class="bi bi-mortarboard" aria-hidden="true"></i> Coaching institutes</span></div><div class="col-lg-9"><p class="small text-muted-portal mb-2">Adaptable secondary templates for:</p><div class="audience-list"><span><i class="bi bi-backpack" aria-hidden="true"></i> Schools</span><span><i class="bi bi-bookshelf" aria-hidden="true"></i> Libraries &amp; reading rooms</span><span><i class="bi bi-activity" aria-hidden="true"></i> Gyms</span></div></div></div></div></section>
<section class="section-space bg-white"><div class="container">
    <div class="row align-items-end mb-4 g-3"><div class="col-lg-7"><p class="eyebrow">Concrete daily workflows</p><h2 class="display-6 fw-bold section-title mb-0">Replace the register.<br>Keep the rhythm.</h2></div><div class="col-lg-5"><p class="text-muted-portal mb-0">Move from attendance, collection, and follow-up tasks into a repeatable operating loop.</p></div></div>
    <div class="row g-4 mt-2">
        @foreach ([['calendar2-check', 'Check in a batch', 'Open a batch roster, mark present or absent, then review the monthly attendance trail.'], ['repeat', 'Repeat the collection cycle', 'Reuse fee structures and membership plans, record payments, and see every outstanding balance.'], ['whatsapp', 'Close overdue follow-ups', 'Find fee dues and prepare WhatsApp reminders for contacts who have opted in.'], ['printer', 'Printable receipts and IDs', 'Download payment receipts and student ID cards whenever families ask.']] as [$icon, $title, $description])
            <div class="col-md-6 col-lg-3"><div class="card portal-card workflow-card h-100 p-4"><span class="feature-icon mb-4"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><h3 class="h5 fw-bold">{{ $title }}</h3><p class="text-muted-portal mb-0">{{ $description }}</p></div></div>
        @endforeach
    </div>
    <a href="{{ route('features') }}" class="d-inline-flex align-items-center gap-2 fw-semibold mt-4">See what's available <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</div></section>
<section class="section-space"><div class="container"><div class="cta-panel p-4 p-md-5 d-lg-flex align-items-center justify-content-between gap-4"><div><p class="eyebrow text-white-50">Built for coaching operations</p><h2 class="h1 fw-bold text-white mb-2">Put the spreadsheet down.</h2><p class="text-white-50 mb-0">Create your coaching workspace in minutes.</p></div><div class="d-flex flex-wrap gap-3 mt-4 mt-lg-0">@guest <a class="btn btn-light px-4 py-2 fw-semibold" href="{{ route('register') }}">Set up your institute</a> @endguest <a class="btn btn-outline-light px-4 py-2" href="{{ route('contact') }}">Contact us</a></div></div></div></section>
@endsection
