<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif
    <link rel="preload" as="image" href="{{ asset('assets/images/iso-blueprint-hero.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
    @unless(View::hasSection('prototype_design'))
        <link rel="stylesheet" href="{{ asset('assets/site-refresh.css') }}">
    @endunless
    <link rel="stylesheet" href="{{ asset('assets/site-corporate.css') }}?v={{ filemtime(public_path('assets/site-corporate.css')) }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('assets/site-motion.css') }}?v={{ filemtime(public_path('assets/site-motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/compliance-constellation.css') }}?v={{ filemtime(public_path('assets/compliance-constellation.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/consulting-journey.css') }}?v={{ filemtime(public_path('assets/consulting-journey.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/interactive-sections.css') }}?v={{ filemtime(public_path('assets/interactive-sections.css')) }}">
</head>
<body class="@yield('body_class')">
    <div class="site-shell">
        <header class="site-header">
            <div class="nav-shell">
                <div class="container site-header__inner">
                    <a class="brand" href="{{ route('site.home') }}">
                        <span class="brand-mark">AG</span>
                        <span class="brand-text">
                            <strong>Archive GRC</strong>
                            <small>Consultants</small>
                        </span>
                    </a>

                    <button class="menu-toggle" type="button" data-menu-toggle aria-label="Toggle menu" aria-expanded="false">
                        <span></span><span></span><span></span>
                    </button>

                    <nav class="site-nav" data-site-nav aria-label="Primary navigation">
                        <a href="{{ route('site.home') }}">Home</a>
                        <details class="nav-dropdown">
                            <summary>Frameworks</summary>
                            <div class="nav-dropdown__menu">
                                <a href="{{ route('site.standards') }}">Frameworks overview</a>
                                <a href="{{ route('site.page', ['slug' => 'frameworks/iso-9001']) }}">ISO 9001</a>
                                <a href="{{ route('site.page', ['slug' => 'frameworks/iso-14001']) }}">ISO 14001</a>
                                <a href="{{ route('site.page', ['slug' => 'frameworks/iso-45001']) }}">ISO 45001</a>
                                <a href="{{ route('site.page', ['slug' => 'frameworks/ndis-practice-standards']) }}">NDIS Practice Standards</a>
                                <a href="{{ route('site.page', ['slug' => 'frameworks/aged-care-quality-standards']) }}">Aged Care Quality Standards</a>
                            </div>
                        </details>
                        <details class="nav-dropdown">
                            <summary>Services</summary>
                            <div class="nav-dropdown__menu">
                                <a href="{{ route('site.page', 'services') }}">Services overview</a>
                                <a href="{{ route('site.page', ['slug' => 'services/gap-assessment']) }}">Gap Assessment</a>
                                <a href="{{ route('site.page', ['slug' => 'services/risk-documentation']) }}">Risk Documentation</a>
                                <a href="{{ route('site.page', ['slug' => 'services/implementation-support']) }}">Implementation Support</a>
                                <a href="{{ route('site.page', ['slug' => 'services/internal-audit']) }}">Internal Audit</a>
                                <a href="{{ route('site.page', ['slug' => 'services/certification-audit-support']) }}">Certification Audit Support</a>
                                <a href="{{ route('site.page', ['slug' => 'services/ongoing-maintenance']) }}">Ongoing Maintenance</a>
                            </div>
                        </details>
                        <a href="{{ route('site.page', 'case-studies') }}">Case Studies</a>
                        <a href="{{ route('site.page', 'insights') }}">Insights</a>
                        <a href="{{ route('site.page', 'about-us') }}">About Us</a>
                        <a href="{{ route('site.page', 'contact-us') }}">Contact</a>
                    </nav>

                    <div class="header-actions">
                        <a class="header-link" href="{{ route('login') }}">Portal</a>
                        <a class="header-cta" href="{{ route('site.page', 'contact-us') }}">Book a call</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="site-main">
            @if (session('success'))
                <div class="container flash flash--success">{{ session('success') }}</div>
            @endif

            @yield('content')
        </main>

        <footer class="site-footer" data-footer-network>
            <div class="container footer-grid footer-grid--minimal">
                <svg class="footer-network" viewBox="0 0 1160 180" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M 410 64 C 560 64, 640 64, 790 64" />
                    <circle cx="410" cy="64" r="4" />
                    <circle cx="790" cy="64" r="4" />
                </svg>
                <div class="footer-brand">
                    <strong>Archive GRC Consultants</strong>
                    <p>Practical governance, risk, compliance, and audit-readiness systems your team can explain.</p>
                    <div class="footer-contact-links" aria-label="Office telephone numbers">
                        <a href="tel:+610289359472">Sydney (+61) 02 8935 9472</a>
                        <a href="tel:+610391908986">Melbourne (+61) 03 9190 8986</a>
                        <a href="tel:+610737269590">Brisbane (+61) 07 3726 9590</a>
                    </div>
                </div>
                <div class="footer-navigation">
                    <h3>Navigate</h3>
                    <div class="footer-link-list">
                        <a href="{{ route('site.home') }}">Home</a>
                        <a href="{{ route('site.page', 'services') }}">Services</a>
                        <a href="{{ route('site.standards') }}">Frameworks</a>
                        <a href="{{ route('site.page', 'case-studies') }}">Case Studies</a>
                        <a href="{{ route('site.page', 'insights') }}">Insights</a>
                        <a href="{{ route('site.page', 'about-us') }}">About</a>
                        <a href="{{ route('site.page', 'contact-us') }}">Contact</a>
                        <a href="{{ route('login') }}">Portal</a>
                    </div>
                </div>
            </div>
            <div class="container footer-bottom">
                <span>&copy; {{ now()->year }} Archive GRC Consultants. All rights reserved.</span>
                <span>Designed for calm, audit-ready momentum.</span>
            </div>
        </footer>
    </div>
    <script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
