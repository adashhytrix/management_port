<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="@yield('body-class')">
<a class="skip-link" href="#admin-main">Skip to content</a>
<div class="admin-shell d-lg-flex">
    <aside class="admin-sidebar offcanvas-lg offcanvas-start d-flex flex-column" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
        <div class="sidebar-brand d-flex align-items-center justify-content-between gap-2">
            <a href="{{ route('home') }}" class="fw-bold d-flex align-items-center gap-2" id="adminSidebarLabel"><span class="brand-mark"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span><span>{{ config('app.name') }}</span></a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close navigation"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column flex-grow-1 sidebar-body">
            <div class="sidebar-caption">Workspace</div>
            <nav class="nav flex-column gap-1" aria-label="Admin navigation">
                @if (auth()->user()->canAccessArea('institute-admin'))
                    @include('layouts.partials.institute-navigation')
                @else
                    <a class="nav-link {{ request()->routeIs('*.dashboard') ? 'active' : '' }}" @if(request()->routeIs('*.dashboard')) aria-current="page" @endif href="@yield('dashboard-url')"><i class="bi bi-columns-gap" aria-hidden="true"></i> Dashboard</a>
                    @if (auth()->user()->canAccessArea('staff'))
                        <a class="nav-link {{ request()->routeIs('staff.attendance') ? 'active' : '' }}" @if(request()->routeIs('staff.attendance')) aria-current="page" @endif href="{{ route('staff.attendance') }}"><i class="bi bi-calendar-check" aria-hidden="true"></i> Attendance</a>
                        <a class="nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}" @if(request()->routeIs('documents.*')) aria-current="page" @endif href="{{ route('documents.index') }}"><i class="bi bi-printer" aria-hidden="true"></i> ID cards &amp; receipts</a>
                        <a class="nav-link {{ request()->routeIs('reports.institute') ? 'active' : '' }}" @if(request()->routeIs('reports.institute')) aria-current="page" @endif href="{{ route('reports.institute') }}"><i class="bi bi-bar-chart" aria-hidden="true"></i> Reports</a>
                    @endif
                    @if (auth()->user()->canAccessArea('super-admin'))
                        <a class="nav-link {{ request()->routeIs('super-admin.institutes') ? 'active' : '' }}" @if(request()->routeIs('super-admin.institutes')) aria-current="page" @endif href="{{ route('super-admin.institutes') }}"><i class="bi bi-buildings" aria-hidden="true"></i> Institutes</a>
                        <a class="nav-link {{ request()->routeIs('super-admin.inquiries') ? 'active' : '' }}" @if(request()->routeIs('super-admin.inquiries')) aria-current="page" @endif href="{{ route('super-admin.inquiries') }}"><i class="bi bi-envelope" aria-hidden="true"></i> Inquiries</a>
                        <a class="nav-link {{ request()->routeIs('super-admin.saas-plans') ? 'active' : '' }}" @if(request()->routeIs('super-admin.saas-plans')) aria-current="page" @endif href="{{ route('super-admin.saas-plans') }}"><i class="bi bi-credit-card" aria-hidden="true"></i> SaaS plans</a>
                    @endif
                @endif
            </nav>
            <div class="sidebar-footer mt-auto">
                <span class="sidebar-footer-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                <div><div class="small fw-semibold text-white">@yield('area-label')</div><div class="sidebar-subtext">Your workspace</div></div>
            </div>
        </div>
    </aside>
    <div class="admin-content flex-grow-1">
        <header class="admin-header d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3 min-width-0">
                <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open navigation"><i class="bi bi-list fs-5" aria-hidden="true"></i></button>
                <div class="min-width-0"><div class="admin-header-kicker">@yield('area-label')</div><div class="fw-semibold text-truncate">@yield('title')</div></div>
            </div>
            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <div class="admin-user d-none d-sm-flex"><span class="admin-avatar"><i class="bi bi-person" aria-hidden="true"></i></span><span class="admin-user-copy"><strong>{{ auth()->user()->name }}</strong><small>@yield('area-label')</small></span></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Sign out</button></form>
            </div>
        </header>
        <main class="admin-main" id="admin-main">@yield('content')</main>
    </div>
</div>
@livewireScripts
</body>
</html>
