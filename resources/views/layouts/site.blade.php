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
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body>
    <div class="site-shell">
        <header class="site-header">
            <div class="nav-shell">
                <div class="container site-header__inner">
                    <a class="brand" href="{{ route('site.home') }}">
                        <span class="brand-mark">ISO</span>
                        <span class="brand-text">
                            <strong>ISO Pro</strong>
                            <small>Consulting Services</small>
                        </span>
                    </a>

                    <button class="menu-toggle" type="button" data-menu-toggle aria-label="Toggle menu" aria-expanded="false">
                        <span></span><span></span><span></span>
                    </button>

                    <nav class="site-nav" data-site-nav aria-label="Primary navigation">
                        <a href="{{ route('site.home') }}">Home</a>
                        <a href="{{ route('site.page', 'services') }}">ISO Consulting</a>
                        <a href="{{ route('site.page', 'about-us') }}">About Us</a>
                        <a href="{{ route('site.page', 'news-and-blogs') }}">News and Blog</a>
                        <a href="{{ route('site.page', 'contact-us') }}">Contact</a>
                    </nav>

                    <div class="header-actions">
                        <a class="header-link" href="{{ route('login') }}">Portal</a>
                        <a class="header-cta" href="{{ route('site.page', 'contact-us') }}">Get Certified</a>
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

        <footer class="site-footer">
            <div class="container footer-grid">
                <div class="footer-brand">
                    <strong>ISO Pro Solutions</strong>
                    <p>Blue-white clarity for ISO consulting, management systems, audit readiness, and ongoing compliance support.</p>
                </div>
                <div>
                    <h3>Pages</h3>
                    <a href="{{ route('site.home') }}">Home</a>
                    <a href="{{ route('site.page', 'services') }}">ISO Consulting</a>
                    <a href="{{ route('site.page', 'about-us') }}">About Us</a>
                    <a href="{{ route('site.page', 'news-and-blogs') }}">News and Blog</a>
                </div>
                <div>
                    <h3>Consulting</h3>
                    <a href="{{ route('site.page', 'services') }}">Implementation Planning</a>
                    <a href="{{ route('site.page', 'services') }}">Gap Assessment</a>
                    <a href="{{ route('site.page', 'services') }}">Internal Audits</a>
                    <a href="{{ route('site.page', 'services') }}">System Maintenance</a>
                </div>
                <div>
                    <h3>Contact Us</h3>
                    <a href="tel:+610289359472">Sydney (+61) 02 8935 9472</a>
                    <a href="tel:+610391908986">Melbourne (+61) 03 9190 8986</a>
                    <a href="tel:+610737269590">Brisbane (+61) 07 3726 9590</a>
                    <a href="{{ route('site.page', 'contact-us') }}">Send an Enquiry</a>
                </div>
            </div>
            <div class="container footer-bottom">
                <span>&copy; {{ now()->year }} ISO Pro Solutions. All rights reserved.</span>
                <span>Designed for calm, audit-ready momentum.</span>
            </div>
        </footer>
    </div>
    <script src="{{ asset('assets/app.js') }}" defer></script>
</body>
</html>
