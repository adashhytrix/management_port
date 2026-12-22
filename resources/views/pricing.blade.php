@extends('layouts.public', ['title' => 'Pricing'])
@section('content')
<section class="page-hero text-center"><div class="container"><p class="eyebrow">Pricing that scales with operations</p><h1 class="display-5 fw-bold section-title">Pay for the institute you run.</h1><p class="lead text-muted-portal mx-auto page-intro mb-0">Packages are sized by active students or members, staff seats, branches, and monthly reminder volume—not vague feature gates.</p></div></section>
<section class="section-space bg-white"><div class="container">
    <div class="text-center mb-5"><span class="pricing-frequency">Monthly billing</span><p class="small text-muted-portal mt-3 mb-0">Indicative INR pricing before applicable GST. Final plans are confirmed before payment.</p></div>
    <div class="row g-4 align-items-stretch">
        <div class="col-lg-4"><div class="card portal-card pricing-tier h-100 p-4 p-md-5">
            <p class="eyebrow mb-2">Essentials</p><h2 class="h2 fw-bold mb-2">₹999 <span class="fs-6 fw-normal text-muted-portal">/ month</span></h2><p class="text-muted-portal">For one-location institutes moving off registers.</p>
            <ul class="pricing-limits list-unstyled">
                <li><strong>250</strong> active students / members</li>
                <li><strong>3</strong> staff seats</li>
                <li><strong>1</strong> branch</li>
                <li><strong>500</strong> reminder attempts / month</li>
            </ul>
            <ul class="list-unstyled pricing-list mb-4"><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Attendance, fees, and memberships</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> CSV / Excel import and export</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Receipts and student IDs</li></ul>
            <div class="pricing-onboarding mt-auto"><span class="status-chip">Self-serve trial</span><p class="small text-muted-portal mt-2 mb-3">Explore a workspace before choosing a paid plan. Setup is self-managed.</p></div>
            @guest <a class="btn btn-outline-primary w-100" href="{{ route('register') }}">Start self-serve</a> @else <a class="btn btn-outline-primary w-100" href="{{ route(auth()->user()->dashboardArea().'.dashboard') }}">Open workspace</a> @endguest
        </div></div>
        <div class="col-lg-4"><div class="card portal-card pricing-tier pricing-featured h-100 p-4 p-md-5">
            <span class="pricing-popular">Most useful for coaching institutes</span>
            <p class="eyebrow mb-2">Growth</p><h2 class="h2 fw-bold mb-2">₹2,499 <span class="fs-6 fw-normal text-muted-portal">/ month</span></h2><p class="text-muted-portal">For busy institutes with multiple batches and teams.</p>
            <ul class="pricing-limits list-unstyled">
                <li><strong>1,000</strong> active students / members</li>
                <li><strong>10</strong> staff seats</li>
                <li><strong>3</strong> branches</li>
                <li><strong>5,000</strong> reminder attempts / month</li>
            </ul>
            <ul class="list-unstyled pricing-list mb-4"><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Everything in Essentials</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Priority product support</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Multi-branch operating guidance</li></ul>
            <div class="pricing-onboarding mt-auto"><span class="status-chip">Optional assisted setup</span><p class="small text-muted-portal mt-2 mb-3">Start self-serve or book a guided register migration and team setup session.</p></div>
            <a class="btn btn-primary w-100" href="{{ route('contact') }}">Plan my move</a>
        </div></div>
        <div class="col-lg-4"><div class="card portal-card pricing-tier h-100 p-4 p-md-5">
            <p class="eyebrow mb-2">Scale</p><h2 class="h2 fw-bold mb-2">Custom</h2><p class="text-muted-portal">For networks with higher limits and migration needs.</p>
            <ul class="pricing-limits list-unstyled">
                <li><strong>1,000+</strong> active students / members</li>
                <li><strong>Custom</strong> staff seat pool</li>
                <li><strong>Custom</strong> branch count</li>
                <li><strong>Custom</strong> reminder volume</li>
            </ul>
            <ul class="list-unstyled pricing-list mb-4"><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Everything in Growth</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Agreed service response targets</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Rollout plan and launch review</li></ul>
            <div class="pricing-onboarding mt-auto"><span class="status-chip">Assisted onboarding</span><p class="small text-muted-portal mt-2 mb-3">A scoped migration, staff setup, branch plan, and agreed support window.</p></div>
            <a class="btn btn-outline-primary w-100" href="{{ route('contact') }}">Request a rollout plan</a>
        </div></div>
    </div>
    <div class="pricing-note mt-4"><i class="bi bi-info-circle" aria-hidden="true"></i><p class="mb-0">Active limits count current students or members, not historical records. Usage limits are commercial plan limits today; the workspace does not automatically disable access or block overages. We review usage with you before changing a plan.</p></div>
</div></section>
<section class="section-space"><div class="container">
    <div class="row justify-content-center"><div class="col-lg-9">
        <div class="text-center mb-4"><p class="eyebrow">Pricing FAQ</p><h2 class="display-6 fw-bold section-title">The details before you commit.</h2></div>
        <div class="pricing-faq">
            <details open><summary>How does billing work?</summary><p>Plans are recurring charges at the price and interval shown in your signed-in subscription screen. Razorpay handles authorization and payments. The current billing implementation has a finite number of cycles and cancellation is immediate; it does not issue a refund or automatically renew after the final cycle. Subscription status does not change workspace access.</p></details>
            <details><summary>Is GST included, and will I receive an invoice?</summary><p>Prices are shown before applicable GST. The workspace currently generates payment receipts for fees you record, not SaaS tax invoices. GST-compliant subscription invoices must be supplied separately by the platform billing team or through the configured payment provider, with your legal name, address, and GSTIN confirmed before billing.</p></details>
            <details><summary>Can I export my data before leaving?</summary><p>Yes. Institute Admins can export the complete current student register as CSV or Excel at any time, and download student ID cards and payment receipts as PDFs. Deleted student records remain outside the active-register export. Contact us before a full-account exit if you need a structured archive of other operational records.</p></details>
            <details><summary>What support response time should I expect?</summary><p>Essentials support requests receive a first response within two business days. Growth receives a first response within one business day. Scale customers receive the response targets agreed in their rollout scope. Business days and priority support hours are communicated by the support team; critical security and access incidents are triaged first.</p></details>
            <details><summary>What is self-serve, and what is assisted onboarding?</summary><p>Self-serve means you create the institute workspace, import your register, and configure the team yourself. Assisted onboarding is a separately scoped session or rollout covering register cleanup, migration review, staff setup, and launch planning. The Growth setup session is optional; Scale includes assisted onboarding in the rollout scope.</p></details>
            <details><summary>Are staff seats, branches, and reminder volume charged separately?</summary><p>They are included up to the limits in each package. A Scale package is required for custom combinations. WhatsApp provider charges or usage outside the included reminder attempts may be agreed separately and are not the same as your SaaS subscription.</p></details>
        </div>
    </div></div>
</div></section>
@endsection
