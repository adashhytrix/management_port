<div class="sidebar-caption">Core</div>
<a class="nav-link {{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('super-admin.dashboard')) aria-current="page" @endif href="{{ route('super-admin.dashboard') }}"><i class="bi bi-columns-gap" aria-hidden="true"></i> Dashboard</a>
<a class="nav-link {{ request()->routeIs('super-admin.institutes') ? 'active' : '' }}" @if(request()->routeIs('super-admin.institutes')) aria-current="page" @endif href="{{ route('super-admin.institutes') }}"><i class="bi bi-buildings" aria-hidden="true"></i> Institutes</a>
<a class="nav-link {{ request()->routeIs('super-admin.users') ? 'active' : '' }}" @if(request()->routeIs('super-admin.users')) aria-current="page" @endif href="{{ route('super-admin.users') }}"><i class="bi bi-people" aria-hidden="true"></i> Users</a>

<div class="sidebar-caption sidebar-group">Growth &amp; Billing</div>
<a class="nav-link {{ request()->routeIs('super-admin.saas-plans') ? 'active' : '' }}" @if(request()->routeIs('super-admin.saas-plans')) aria-current="page" @endif href="{{ route('super-admin.saas-plans') }}"><i class="bi bi-credit-card" aria-hidden="true"></i> SaaS plans</a>
<a class="nav-link {{ request()->routeIs('super-admin.subscriptions') ? 'active' : '' }}" @if(request()->routeIs('super-admin.subscriptions')) aria-current="page" @endif href="{{ route('super-admin.subscriptions') }}"><i class="bi bi-receipt" aria-hidden="true"></i> Subscriptions</a>
<a class="nav-link {{ request()->routeIs('super-admin.inquiries') ? 'active' : '' }}" @if(request()->routeIs('super-admin.inquiries')) aria-current="page" @endif href="{{ route('super-admin.inquiries') }}"><i class="bi bi-envelope" aria-hidden="true"></i> Contact inquiries</a>

<div class="sidebar-caption sidebar-group">System</div>
<a class="nav-link {{ request()->routeIs('super-admin.audit-logs') ? 'active' : '' }}" @if(request()->routeIs('super-admin.audit-logs')) aria-current="page" @endif href="{{ route('super-admin.audit-logs') }}"><i class="bi bi-journal-text" aria-hidden="true"></i> Audit logs</a>
<a class="nav-link {{ request()->routeIs('super-admin.settings') ? 'active' : '' }}" @if(request()->routeIs('super-admin.settings')) aria-current="page" @endif href="{{ route('super-admin.settings') }}"><i class="bi bi-sliders" aria-hidden="true"></i> Settings</a>
