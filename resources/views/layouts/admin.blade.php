<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operations Portal') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/portal.css') }}?v={{ filemtime(public_path('assets/portal.css')) }}">
</head>
<body class="admin-body">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="portal-shell">
        <aside class="portal-sidebar" data-admin-sidebar>
            <div class="portal-brand">
                <span class="portal-brand__mark">{{ data_get($siteContent, 'brand.mark') }}</span>
                <span>
                    <strong>{{ data_get($siteContent, 'brand.short_name') }}</strong>
                    <small>Operations portal</small>
                </span>
            </div>
            <nav class="portal-nav" aria-label="Portal navigation">
                <p>Workspace</p>
                <a @class(['active' => request()->routeIs('admin.dashboard')]) href="{{ route('admin.dashboard') }}">Overview</a>
                <a @class(['active' => request()->routeIs('admin.requests.*')]) href="{{ route('admin.requests.index') }}">Requests</a>
                <a @class(['active' => request()->routeIs('admin.clients.*')]) href="{{ route('admin.clients.index') }}">Clients</a>
                <a @class(['active' => request()->routeIs('admin.conversations.*')]) href="{{ route('admin.conversations.index') }}">Conversations</a>
                <a @class(['active' => request()->routeIs('admin.reports.*')]) href="{{ route('admin.reports.index') }}">Portfolio reports</a>
                <a @class(['active' => request()->routeIs('admin.compliance.*')]) href="{{ route('admin.compliance.index') }}">Compliance modules</a>
                @if (auth()->user()->isAdmin())
                    <p>Administration</p>
                    <a @class(['active' => request()->routeIs('admin.landing.*')]) href="{{ route('admin.landing.edit') }}">Landing page</a>
                    <a @class(['active' => request()->routeIs('admin.services.*')]) href="{{ route('admin.services.index') }}">Services</a>
                    <a @class(['active' => request()->routeIs('admin.frameworks.*')]) href="{{ route('admin.frameworks.index') }}">Standards</a>
                    <a @class(['active' => request()->routeIs('admin.site-settings.*')]) href="{{ route('admin.site-settings.edit') }}">Header &amp; footer</a>
                    <a @class(['active' => request()->routeIs('admin.team.*')]) href="{{ route('admin.team.index') }}">Team &amp; roles</a>
                    <a @class(['active' => request()->routeIs('admin.governance.audit')]) href="{{ route('admin.governance.audit') }}">Audit log</a>
                    <a @class(['active' => request()->routeIs('admin.governance.email')]) href="{{ route('admin.governance.email') }}">Email delivery</a>
                @endif
            </nav>
            <div class="portal-sidebar__footer">
                <a href="{{ route('site.home') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                    View website
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="portal-sidebar-logout-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px;"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        Sign out
                    </button>
                </form>
            </div>
        </aside>

        <div class="portal-workspace">
            <header class="portal-topbar">
                <button class="portal-mobile-menu" type="button" data-admin-toggle>Menu</button>
                <form class="portal-global-search" action="{{ route('admin.requests.index') }}" method="GET">
                    <input name="search" value="{{ request('search') }}" placeholder="Search requests, clients or reference">
                </form>
                <div class="portal-profile">
                    <span>{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <div>
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->roleLabel() }}</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="portal-topbar-logout">
                    @csrf
                    <button type="submit" class="portal-logout-btn" title="Sign out of Operations Portal">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <span>Sign out</span>
                    </button>
                </form>
            </header>

            <main class="portal-main" id="main-content" tabindex="-1">
                @if (session('success'))
                    <div class="flash flash--success">{{ session('success') }}</div>
                @endif

                @if ($errors->any())
                    <div class="flash flash--error">
                        <strong>Please check the form.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    <script src="{{ asset('assets/portal.js') }}?v={{ filemtime(public_path('assets/portal.js')) }}" defer></script>
</body>
</html>
