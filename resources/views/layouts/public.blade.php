<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ config('brand.favicon_url', asset(config('brand.favicon'))) }}">
    <link rel="apple-touch-icon" href="{{ config('brand.favicon_url', asset(config('brand.favicon'))) }}">
    <link rel="manifest" href="{{ route('site.manifest') }}">
    <meta name="theme-color" content="#325bd4">
    @php
        $pageTitle = $title ?? 'Coaching Institute Operations';
        $pageDescription = $description ?? 'Replace coaching institute spreadsheets and paper registers. Manage admissions, batches, fees, attendance, and reminders in one workspace.';
        $canonical = url()->current();
        $socialImage = config('brand.social_image') ?: asset('social-card.svg');
        $organization = [
            '@type' => 'Organization',
            '@id' => rtrim(config('brand.official_url'), '/').'#organization',
            'name' => config('brand.name'),
            'url' => config('brand.official_url'),
            'logo' => config('brand.logo_url', asset(config('brand.logo'))),
        ];
        if (config('brand.support_email')) {
            $organization['email'] = config('brand.support_email');
            $organization['contactPoint'] = [[
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'email' => config('brand.support_email'),
            ]];
        }
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $organization,
                [
                    '@type' => 'SoftwareApplication',
                    '@id' => rtrim(config('brand.official_url'), '/').'#software',
                    'name' => config('brand.name'),
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web',
                    'url' => config('brand.official_url'),
                    'description' => 'Coaching-institute operations software for students, attendance, fees, memberships, reminders, receipts, and ID cards.',
                    'publisher' => ['@id' => rtrim(config('brand.official_url'), '/').'#organization'],
                    'offers' => [
                        '@type' => 'Offer',
                        'url' => route('pricing'),
                        'priceCurrency' => 'INR',
                    ],
                ],
                [
                    '@type' => $schemaType ?? 'WebPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $pageTitle,
                    'description' => $pageDescription,
                    'url' => $canonical,
                    'isPartOf' => ['@id' => rtrim(config('brand.official_url'), '/').'#software'],
                ],
            ],
        ];
    @endphp
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="{{ ($schemaType ?? '') === 'TechArticle' ? 'article' : 'website' }}">
    <meta property="og:site_name" content="{{ config('brand.name') }}">
    <meta property="og:title" content="{{ $pageTitle }} | {{ config('brand.name') }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $socialImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }} | {{ config('brand.name') }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $socialImage }}">
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <title>{{ $pageTitle }} | {{ config('brand.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="public-site">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <nav class="navbar navbar-expand-lg sticky-top bg-white border-bottom py-3" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand fw-bold d-inline-flex align-items-center gap-2 me-lg-5" href="{{ route('home') }}" aria-label="{{ config('brand.name') }} home">
                <img class="brand-logo-mark sidebar-logo-mark" src="{{ config('brand.favicon_url', asset(config('brand.favicon'))) }}" alt="" width="38" height="38">
                <span>{{ config('brand.name') }}</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#public-nav" aria-controls="public-nav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="public-nav">
                <ul class="navbar-nav me-auto gap-lg-2 py-3 py-lg-0">
                    @foreach (['home' => 'Home', 'features' => 'Features', 'pricing' => 'Pricing', 'compare' => 'Compare', 'docs' => 'Docs', 'about' => 'About', 'contact' => 'Contact'] as $route => $label)
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs($route) ? 'active fw-semibold' : '' }}" @if(request()->routeIs($route)) aria-current="page" @endif href="{{ route($route) }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
                <div class="d-flex flex-wrap align-items-center gap-2 pb-2 pb-lg-0">
                    @guest
                        <a class="btn btn-link text-body fw-semibold" href="{{ route('login') }}">Sign in</a>
                        <a class="btn btn-primary px-4" href="{{ route('register') }}">Get started <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
                    @else
                        @if ($area = auth()->user()->dashboardArea())
                            <a class="btn btn-primary" href="{{ route($area.'.dashboard') }}">Dashboard</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary" type="submit">Sign out</button></form>
                    @endguest
                </div>
            </div>
        </div>
    </nav>
    <main id="main-content">{{ $slot ?? '' }}@yield('content')</main>
    <footer class="public-footer">
        <div class="container py-5">
            <div class="row gy-4 justify-content-between">
                <div class="col-lg-5">
                    <a class="fw-bold fs-5 d-inline-flex align-items-center gap-2 text-white mb-3" href="{{ route('home') }}" aria-label="{{ config('brand.name') }} home"><img class="brand-logo-mark sidebar-logo-mark" src="{{ config('brand.favicon_url', asset(config('brand.favicon'))) }}" alt="" width="38" height="38"><span>{{ config('brand.name') }}</span></a>
                    <p class="footer-muted mb-0">{{ config('brand.tagline') }}. Replace registers with clear daily workflows.</p>
                </div>
                <div class="col-6 col-lg-auto"><h2 class="footer-heading">Explore</h2><ul class="list-unstyled footer-links"><li><a href="{{ route('features') }}">Features</a></li><li><a href="{{ route('pricing') }}">Pricing</a></li><li><a href="{{ route('compare') }}">Brand comparison</a></li><li><a href="{{ route('docs') }}">Documentation</a></li><li><a href="{{ route('about') }}">About</a></li></ul></div>
                @if (config('brand.support_email') || config('brand.sales_email') || config('brand.phone') || config('brand.whatsapp') || config('brand.gstin'))
                    <div class="col-12 col-lg-auto"><h2 class="footer-heading">Contact</h2><ul class="list-unstyled footer-links footer-contact">
                        @if(config('brand.support_email'))<li><i class="bi bi-life-preserver me-2" aria-hidden="true"></i><a href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a><span class="d-block small ms-4 footer-muted">Support</span></li>@endif
                        @if(config('brand.sales_email'))<li><i class="bi bi-envelope me-2" aria-hidden="true"></i><a href="mailto:{{ config('brand.sales_email') }}">{{ config('brand.sales_email') }}</a><span class="d-block small ms-4 footer-muted">Sales</span></li>@endif
                        @if(config('brand.phone'))<li><i class="bi bi-telephone me-2" aria-hidden="true"></i><a href="tel:{{ preg_replace('/\s+/', '', config('brand.phone')) }}">{{ config('brand.phone') }}</a></li>@endif
                        @if(config('brand.whatsapp'))<li><i class="bi bi-whatsapp me-2" aria-hidden="true"></i><a href="https://wa.me/{{ ltrim(config('brand.whatsapp'), '+') }}" target="_blank" rel="noopener noreferrer">{{ config('brand.whatsapp') }}</a></li>@endif
                        @if(config('brand.gstin'))<li class="small footer-muted"><strong class="text-white">GSTIN:</strong> {{ config('brand.gstin') }}</li>@endif
                    </ul></div>
                @endif
                <div class="col-6 col-lg-auto"><h2 class="footer-heading">Get started</h2><ul class="list-unstyled footer-links">
                    <li><a href="{{ route('contact') }}">Contact us</a></li><li><a href="{{ route('legal') }}">Legal &amp; contact</a></li>
                    @guest
                        <li><a href="{{ route('login') }}">Sign in</a></li><li><a href="{{ route('register') }}">Create an account</a></li>
                    @else
                        @if ($footerArea = auth()->user()->dashboardArea())<li><a href="{{ route($footerArea.'.dashboard') }}">Dashboard</a></li>@endif
                    @endguest
                </ul></div>
            </div>
            @php
                $officialHost = parse_url(config('brand.official_url'), PHP_URL_HOST);
                $showOfficialUrl = $officialHost && ! in_array($officialHost, ['localhost', '127.0.0.1', '::1'], true);
            @endphp
            <div class="footer-bottom mt-5 pt-4 small footer-muted">&copy; {{ date('Y') }} {{ config('brand.legal_name') ?: config('brand.name') }}.@if ($showOfficialUrl) Official site: <a class="footer-muted" href="{{ config('brand.official_url') }}" rel="noopener">{{ config('brand.official_url') }}</a>@endif</div>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
