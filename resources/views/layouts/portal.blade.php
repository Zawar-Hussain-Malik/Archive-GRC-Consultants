<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Client portal') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/portal.css') }}?v={{ filemtime(public_path('assets/portal.css')) }}">
</head>
<body class="admin-body">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    @php
        $portalUser = auth('client')->user();
        $unreadNotifications = $portalUser->portalNotifications()->unread()->count();
        $unreadMessages = \App\Models\ConversationMessage::whereHas('thread', fn ($query) => $query->where('client_id', $portalUser->client_id))->where('sender_type', 'admin')->whereNull('read_by_client_at')->count();
    @endphp
    <div class="portal-shell">
        <aside class="portal-sidebar" data-admin-sidebar>
            <div class="portal-brand">
                <span class="portal-brand__mark">{{ data_get($siteContent, 'brand.mark') }}</span>
                <span>
                    <strong>{{ data_get($siteContent, 'brand.short_name') }}</strong>
                    <small>Client portal</small>
                </span>
            </div>
            <nav class="portal-nav" aria-label="Client portal navigation">
                <p>Workspace</p>
                <a @class(['active' => request()->routeIs('portal.dashboard')]) href="{{ route('portal.dashboard') }}">Dashboard</a>
                <a @class(['active' => request()->routeIs('portal.company.*')]) href="{{ route('portal.company.edit') }}">Company</a>
                <a @class(['active' => request()->routeIs('portal.modules.*')]) href="{{ route('portal.modules.index') }}">Modules</a>
                <a @class(['active' => request()->routeIs('portal.history')]) href="{{ route('portal.history') }}">History</a>
                <a @class(['active' => request()->routeIs('portal.conversations.*')]) href="{{ route('portal.conversations.index') }}">Conversations @if($unreadMessages)<span class="portal-nav-badge">{{ $unreadMessages }}</span>@endif</a>
                @if (Route::has('portal.request.create') && auth('client')->user()->role !== 'viewer')
                    <a @class(['active' => request()->routeIs('portal.request.*')]) href="{{ route('portal.request.create') }}">New request</a>
                @endif
                @if (Route::has('portal.profile'))
                    <a @class(['active' => request()->routeIs('portal.profile')]) href="{{ route('portal.profile') }}">Profile</a>
                @endif
                <a @class(['active' => request()->routeIs('portal.security.*')]) href="{{ route('portal.security.edit') }}">Security</a>
                <a @class(['active' => request()->routeIs('portal.notifications.*')]) href="{{ route('portal.notifications.index') }}">Notifications @if($unreadNotifications)<span class="portal-nav-badge">{{ $unreadNotifications }}</span>@endif</a>
            </nav>
            <div class="portal-sidebar__footer">
                <a href="{{ route('site.home') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                    View website
                </a>
                <form method="POST" action="{{ route('portal.logout') }}">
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
                <div class="portal-global-search">
                    <strong>{{ auth('client')->user()->client->company }}</strong>
                </div>
                <div class="portal-profile">
                    <span>{{ strtoupper(substr(auth('client')->user()->name, 0, 1)) }}</span>
                    <div>
                        <strong>{{ auth('client')->user()->name }}</strong>
                        <small>Client access</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('portal.logout') }}" class="portal-topbar-logout">
                    @csrf
                    <button type="submit" class="portal-logout-btn" title="Sign out of Client Portal">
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
