@extends('layouts.public', [
    'title' => 'Legal and Contact Details',
    'description' => 'Official legal entity, address, contact, GST and support details for InstituteFlow, with configuration status clearly identified.',
    'schemaType' => 'WebPage',
])
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Official details</p><h1 class="display-5 fw-bold section-title">Legal and contact information.</h1><p class="lead text-muted-portal page-intro mb-0">Use these details to verify the operator of this website and contact the platform team.</p></div></section>
<section class="section-space bg-white"><div class="container"><div class="row g-4"><div class="col-lg-7"><div class="card portal-card p-4 p-md-5">
    <h2 class="h3 fw-bold mb-4">{{ config('brand.name') }}</h2>
    <dl class="legal-details"><dt>Official website</dt><dd>{{ config('brand.official_url') }}</dd><dt>Legal entity</dt><dd>{{ config('brand.legal_name') ?: 'Provided by the operator before launch or contracting.' }}</dd><dt>Registered / business address</dt><dd>{{ config('brand.address') ?: 'Contact the operator for the registered address before signing a paid agreement.' }}</dd><dt>GSTIN</dt><dd>{{ config('brand.gstin') ?: 'Supplied on the applicable GST invoice when registration applies.' }}</dd><dt>Support email</dt><dd>@if(config('brand.support_email'))<a href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a>@else<a href="{{ route('contact') }}">Use the secure contact form</a>@endif</dd><dt>Contact phone</dt><dd>{{ config('brand.phone') ?: 'Not published; use the secure contact form.' }}</dd></dl>
</div></div><div class="col-lg-5"><div class="card portal-card p-4 p-md-5"><p class="eyebrow">Brand identity</p><h2 class="h4 fw-bold">Avoid look-alike pages</h2><p class="text-muted-portal">Search may show similarly named products. Confirm the official URL, use the contact page, and do not send credentials or payment to an unverified account.</p><a class="btn btn-outline-primary" href="{{ route('compare') }}">Read the brand comparison</a></div></div></div></div></section>
@endsection
