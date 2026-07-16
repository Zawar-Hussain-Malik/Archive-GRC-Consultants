<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Client portal') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body class="admin-body">
    <div class="portal-shell">
        <aside class="portal-sidebar" data-admin-sidebar>
            <div class="portal-brand">
                <span class="portal-brand__mark">ISO</span>
                <span>
                    <strong>Pro Solutions</strong>
                    <small>Client portal</small>
                </span>
            </div>
            <nav class="portal-nav" aria-label="Client portal navigation">
                <p>Workspace</p>
                <a @class(['active' => request()->routeIs('portal.dashboard')]) href="{{ route('portal.dashboard') }}">Dashboard</a>
                <a @class(['active' => request()->routeIs('portal.history')]) href="{{ route('portal.history') }}">History</a>
                @if (Route::has('portal.request.create'))
                    <a @class(['active' => request()->routeIs('portal.request.*')]) href="{{ route('portal.request.create') }}">New request</a>
                @endif
                @if (Route::has('portal.profile'))
                    <a @class(['active' => request()->routeIs('portal.profile')]) href="{{ route('portal.profile') }}">Profile</a>
                @endif
            </nav>
            <div class="portal-sidebar__footer">
                <a href="{{ route('site.home') }}">View website</a>
                <form method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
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
