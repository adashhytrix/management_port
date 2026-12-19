@extends('layouts.public', ['title' => 'Pricing'])
@section('content')
<section class="page-hero text-center"><div class="container"><p class="eyebrow">Simple conversations, clear expectations</p><h1 class="display-5 fw-bold section-title">Let's find the right fit.</h1><p class="lead text-muted-portal mx-auto page-intro mb-0">Every organization works differently. Contact us to discuss pricing and what your institute needs.</p></div></section>
<section class="section-space bg-white"><div class="container"><div class="row justify-content-center"><div class="col-lg-7 col-xl-6"><div class="card portal-card pricing-card p-4 p-md-5">
    <span class="feature-icon mb-4"><i class="bi bi-chat-dots" aria-hidden="true"></i></span>
    <p class="eyebrow mb-2">Pricing</p><h2 class="h1 fw-bold">Contact us</h2><p class="text-muted-portal mb-4">Tell us about your institute and we'll help you understand the available options.</p>
    <ul class="list-unstyled pricing-list mb-4"><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Discuss your organization's needs</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Learn what's available today</li><li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Ask about future capabilities</li></ul>
    <a class="btn btn-primary btn-lg w-100" href="{{ route('contact') }}">Request pricing <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
    <p class="small text-muted-portal mt-3 mb-0 text-center">Institute administrators can view available subscription plans after signing in.</p>
</div></div></div></div></section>
@endsection
