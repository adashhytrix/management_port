@extends('layouts.public', [
    'title' => 'InstituteFlow Comparison and Brand Identity',
    'description' => 'Verify the official InstituteFlow service and understand how this coaching-operations workspace differs from similarly named products and projects.',
    'schemaType' => 'AboutPage',
])
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Brand clarification</p><h1 class="display-5 fw-bold section-title">The InstituteFlow you are looking for.</h1><p class="lead text-muted-portal page-intro mb-0">This page identifies our official service, records the similarly named results visible in search, and explains the differences without implying affiliation.</p></div></section>
<section class="section-space bg-white"><div class="container">
    <div class="row g-4">
        <div class="col-lg-7"><div class="card portal-card p-4 p-md-5 h-100"><span class="status-chip mb-3"><i class="bi bi-check-circle me-1" aria-hidden="true"></i> This website</span><h2 class="h2 fw-bold">{{ config('brand.name') }}</h2><p class="text-muted-portal">A coaching-institute operations workspace for replacing attendance, fee, membership, reminder, receipt, and spreadsheet registers.</p><ul class="list-unstyled comparison-checks"><li><i class="bi bi-check-circle-fill"></i> CSV, XLS, and XLSX student-register migration</li><li><i class="bi bi-check-circle-fill"></i> Admin and staff workflows with strict organization boundaries</li><li><i class="bi bi-check-circle-fill"></i> Attendance, fees, memberships, PDF receipts, and student IDs</li><li><i class="bi bi-check-circle-fill"></i> Public Available Now / Next Up roadmap</li></ul><p class="small text-muted-portal mb-0">Verify the address bar against the canonical URL: <strong>{{ config('brand.official_url') }}</strong></p></div></div>
        <div class="col-lg-5"><div class="card portal-card p-4 p-md-5 h-100"><p class="eyebrow">Official contact</p><h2 class="h4 fw-bold">One source of truth</h2><dl class="legal-details"><dt>Service name</dt><dd>{{ config('brand.name') }}</dd><dt>Official site</dt><dd>{{ config('brand.official_url') }}</dd>@if(config('brand.legal_name'))<dt>Legal entity</dt><dd>{{ config('brand.legal_name') }}</dd>@endif @if(config('brand.support_email'))<dt>Support</dt><dd><a href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a></dd>@endif</dl><a class="btn btn-outline-primary" href="{{ route('contact') }}">Confirm through contact</a></div></div>
    </div>
</div></section>
<section class="section-space"><div class="container">
    <p class="eyebrow">Similar search results</p><h2 class="display-6 fw-bold section-title mb-4">Names that are not this service.</h2>
    <div class="comparison-table table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Search result</th><th>How it differs</th><th>Affiliation</th></tr></thead><tbody>
        <tr><td><strong>instituteflow.in</strong><small class="d-block text-muted-portal">School ERP and coaching software result</small></td><td>That result markets its own website, plans, parent app, school ERP, exams, and biometric/QR capabilities.</td><td>No affiliation is established or implied by this documentation. Verify the official address before purchasing.</td></tr>
        <tr><td><strong>institflow.com</strong><small class="d-block text-muted-portal">Self-hosted institute management system</small></td><td>Different spelling and deployment model; markets self-hosting, branch permissions, invoicing, Arabic/Hebrew support, and its own API.</td><td>No affiliation is established or implied by this documentation.</td></tr>
        <tr><td><strong>GitHub InstituteFlow</strong><small class="d-block text-muted-portal">NIRF accreditation project</small></td><td>A higher-education accreditation and quality-assurance code project, not the coaching operations service documented here.</td><td>No affiliation is established or implied by this documentation.</td></tr>
    </tbody></table></div>
    <p class="small text-muted-portal mt-3 mb-0">Search results can change. This clarification reflects the SERP audit performed on 22 December 2026.</p>
</div></section>
<section class="section-space bg-white"><div class="container"><div class="cta-panel p-4 p-md-5 d-lg-flex justify-content-between align-items-center gap-4"><div><p class="eyebrow text-white-50">Documentation before commitment</p><h2 class="h1 fw-bold text-white mb-2">See what is actually available.</h2><p class="text-white-50 mb-0">Review architecture, workflows, migrations, billing, and limits.</p></div><a class="btn btn-light px-4 py-2 fw-semibold" href="{{ route('docs') }}">Open product documentation</a></div></div></section>
@endsection
