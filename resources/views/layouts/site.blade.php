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
    <link rel="preload" as="image" href="{{ asset('assets/images/achieve-grc-logo-crop.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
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
    <link rel="stylesheet" href="{{ asset('assets/brand-site.css') }}?v={{ filemtime(public_path('assets/brand-site.css')) }}">
</head>
<body class="ag-site @yield('body_class')">
    @php($brandName = data_get($siteContent, 'brand.name', 'Achieve GRC Consultants'))
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="site-shell">
        <header class="site-header">
            <div class="nav-shell">
                <div class="container site-header__inner">
                    <a class="brand ag-brand" href="{{ data_get($siteContent, 'header.home_href', '/') }}" aria-label="{{ $brandName }} home">
                        <img src="{{ asset('assets/images/achieve-grc-logo-crop.png') }}" alt="{{ $brandName }}">
                    </a>

                    <button class="menu-toggle" type="button" data-menu-toggle aria-label="Toggle menu" aria-expanded="false">
                        <span></span><span></span><span></span>
                    </button>

                    <nav class="site-nav" data-site-nav aria-label="Primary navigation">
                        <a @class(['is-active' => request()->is('/')]) href="{{ data_get($siteContent, 'header.home_href', '/') }}" @if(request()->is('/')) aria-current="page" @endif>{{ data_get($siteContent, 'header.home_label', 'Home') }}</a>
                        <a @class(['is-active' => request()->is('frameworks*')]) href="{{ data_get($siteContent, 'header.frameworks_href', '/frameworks') }}" @if(request()->is('frameworks*')) aria-current="page" @endif>{{ data_get($siteContent, 'header.frameworks_label', 'Frameworks') }}</a>
                        <a @class(['is-active' => request()->is('services*')]) href="{{ data_get($siteContent, 'header.services_href', '/services') }}" @if(request()->is('services*')) aria-current="page" @endif>{{ data_get($siteContent, 'header.services_label', 'Services') }}</a>
                        <a @class(['is-active' => request()->is('about-us')]) href="{{ data_get($siteContent, 'header.about_href', '/about-us') }}" @if(request()->is('about-us')) aria-current="page" @endif>{{ data_get($siteContent, 'header.about_label', 'About Us') }}</a>
                        <a @class(['is-active' => request()->is('contact-us')]) href="{{ data_get($siteContent, 'header.contact_href', '/contact-us') }}" @if(request()->is('contact-us')) aria-current="page" @endif>{{ data_get($siteContent, 'header.contact_label', 'Contact') }}</a>
                    </nav>

                    <div class="header-actions">
                        <a class="header-link" href="{{ data_get($siteContent, 'header.portal_href') }}">{{ data_get($siteContent, 'header.portal_label') }}</a>
                        <a class="header-cta" href="{{ data_get($siteContent, 'header.cta_href', '/contact-us') }}">{{ data_get($siteContent, 'header.cta_label', 'Book a call') }} <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </div>
            </div>
        </header>

        <main class="site-main" id="main-content" tabindex="-1">
            @if (session('success'))
                <div class="container flash flash--success">{{ session('success') }}</div>
            @endif

            @yield('content')
        </main>

        <footer class="site-footer ag-footer">
            <div class="container footer-grid footer-grid--minimal">
                <div class="footer-brand">
                    <img class="ag-footer__logo" src="{{ asset('assets/images/achieve-grc-logo-light.png') }}" alt="{{ $brandName }}">
                    <p>{{ data_get($siteContent, 'footer.summary') }}</p>
                </div>
                <div class="footer-navigation">
                    <h3>{{ data_get($siteContent, 'footer.navigation_heading', 'Navigation') }}</h3>
                    <div class="footer-link-list">
                        @foreach(collect(data_get($siteContent, 'navigation.footer_items', []))->filter(fn ($item) => in_array($item['href'] ?? '', ['/', '/frameworks', '/services', '/about-us', '/contact-us'], true)) as $item)
                            <a href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="footer-navigation">
                    <h3>Contact</h3>
                    @php($footerPhone = collect(data_get($siteContent, 'contact.phones', []))->first(fn ($phone) => !empty($phone['number'])))
                    <div class="footer-link-list">
                        <a href="mailto:{{ data_get($siteContent, 'contact.email', 'hello@achievegrc.com') ?: 'hello@achievegrc.com' }}">{{ data_get($siteContent, 'contact.email', 'hello@achievegrc.com') ?: 'hello@achievegrc.com' }}</a>
                        @if($footerPhone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $footerPhone['number']) }}">{{ $footerPhone['number'] }}</a>@endif
                        <span>Sydney, Australia</span>
                    </div>
                </div>
            </div>
            <div class="container footer-bottom">
                <span>&copy; {{ now()->year }} {{ data_get($siteContent, 'footer.copyright') }}</span>
                <span>{{ data_get($siteContent, 'footer.tagline', 'Protecting what matters through compliance.') }}</span>
            </div>
        </footer>
    </div>
    <script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
    <script src="{{ asset('assets/brand-site.js') }}?v={{ filemtime(public_path('assets/brand-site.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
