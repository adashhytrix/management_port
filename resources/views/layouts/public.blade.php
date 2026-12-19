<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="A shared foundation for coaching centers, schools, libraries, and gyms.">
    <title>{{ $title ?? 'Welcome' }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="public-site">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <nav class="navbar navbar-expand-lg sticky-top bg-white border-bottom py-3" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2 me-lg-5" href="{{ route('home') }}">
                <span class="brand-mark"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span>
                {{ config('app.name') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#public-nav" aria-controls="public-nav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="public-nav">
                <ul class="navbar-nav me-auto gap-lg-2 py-3 py-lg-0">
                    @foreach (['home' => 'Home', 'features' => 'Features', 'pricing' => 'Pricing', 'about' => 'About', 'contact' => 'Contact'] as $route => $label)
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
                    <a class="fw-bold fs-5 d-inline-flex align-items-center gap-2 text-white mb-3" href="{{ route('home') }}"><span class="brand-mark"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span>{{ config('app.name') }}</a>
                    <p class="footer-muted mb-0">A thoughtful starting point for the organizations that help people learn, grow, and thrive.</p>
                </div>
                <div class="col-6 col-lg-auto"><h2 class="footer-heading">Explore</h2><ul class="list-unstyled footer-links"><li><a href="{{ route('features') }}">Features</a></li><li><a href="{{ route('pricing') }}">Pricing</a></li><li><a href="{{ route('about') }}">About</a></li></ul></div>
                <div class="col-6 col-lg-auto"><h2 class="footer-heading">Get started</h2><ul class="list-unstyled footer-links">
                    <li><a href="{{ route('contact') }}">Contact us</a></li>
                    @guest
                        <li><a href="{{ route('login') }}">Sign in</a></li><li><a href="{{ route('register') }}">Create an account</a></li>
                    @else
                        @if ($footerArea = auth()->user()->dashboardArea())<li><a href="{{ route($footerArea.'.dashboard') }}">Dashboard</a></li>@endif
                    @endguest
                </ul></div>
            </div>
            <div class="footer-bottom mt-5 pt-4 small footer-muted">&copy; {{ date('Y') }} {{ config('app.name') }}. Built for better management.</div>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
