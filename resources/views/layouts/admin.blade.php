<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operations Portal') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body class="admin-body">
    <div class="portal-shell">
        <aside class="portal-sidebar" data-admin-sidebar>
            <div class="portal-brand">
                <span class="portal-brand__mark">ISO</span>
                <span>
                    <strong>Pro Solutions</strong>
                    <small>Operations portal</small>
                </span>
            </div>
            <nav class="portal-nav" aria-label="Portal navigation">
                <p>Workspace</p>
                <a @class(['active' => request()->routeIs('admin.dashboard')]) href="{{ route('admin.dashboard') }}">Overview</a>
                <a @class(['active' => request()->routeIs('admin.requests.*')]) href="{{ route('admin.requests.index') }}">Requests</a>
                <a @class(['active' => request()->routeIs('admin.clients.*')]) href="{{ route('admin.clients.index') }}">Clients</a>
                <a @class(['active' => request()->routeIs('admin.pages.*')]) href="{{ route('admin.pages.index') }}">Website pages</a>
            </nav>
            <div class="portal-sidebar__footer">
                <a href="{{ route('site.home') }}">View website</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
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
                        <small>{{ ucfirst(auth()->user()->role) }}</small>
                    </div>
                </div>
            </header>

            <main class="portal-main">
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
    <script src="{{ asset('assets/app.js') }}" defer></script>
</body>
</html>
