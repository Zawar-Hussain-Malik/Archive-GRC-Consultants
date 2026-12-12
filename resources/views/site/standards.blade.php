@extends('layouts.site')

@section('body_class', 'ag-public-page ag-frameworks')
@section('title', ($page->seo['metaTitle'] ?? 'Frameworks').' | Achieve GRC Consultants')
@section('meta_description', $page->seo['metaDescription'] ?? 'Explore practical support for ISO and industry frameworks.')

@php
    $sections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true);
    $hero = $sections->firstWhere('type', 'hero') ?? [];
    $directorySection = $sections->firstWhere('id', 'framework-selector') ?? [];
    $mapping = $sections->firstWhere('id', 'framework-coverage-explorer') ?? [];
    $cta = $sections->firstWhere('id', 'frameworks-cta') ?? [];
    $frameworks = collect($frameworks ?? [])->values();
    $categoryLabels = [
        'information-security' => 'Information security',
        'privacy' => 'Privacy',
        'business-continuity' => 'Business continuity',
        'risk-governance' => 'Risk & governance',
        'industry-compliance' => 'Industry compliance',
    ];
    $availableCategories = $frameworks->flatMap(fn ($framework) => $framework['categories'] ?? [])->unique()->values();
@endphp

@section('content')
    <section class="ag-hero ag-hero--inner">
        <div class="container ag-hero__grid">
            <div class="ag-hero__copy" data-reveal>
                <p class="ag-eyebrow">{{ $hero['eyebrow'] ?? 'Framework navigator' }}</p>
                <h1>{{ $hero['title'] ?? 'Turn standards into a system that works.' }}</h1>
                <p class="ag-lead">{{ $hero['subtitle'] ?? 'We help organisations interpret, implement and maintain the standards that matter—turning complex requirements into practical controls and better outcomes.' }}</p>
                <div class="ag-actions">
                    <a class="ag-button ag-button--primary" href="#framework-directory">Explore frameworks <span aria-hidden="true">&rarr;</span></a>
                </div>
            </div>
            <figure class="ag-hero__art ag-framework-hero-art" data-reveal>
                <img src="{{ asset('assets/images/frameworks-hero.png') }}" alt="Connected framework rings aligning along a gold pathway">
                <div class="ag-framework-tags" aria-hidden="true">
                    @foreach($frameworks->take(6) as $framework)<span>{{ $framework['short'] }}</span>@endforeach
                </div>
            </figure>
        </div>
    </section>

    <section class="ag-filter-section" id="framework-directory" data-framework-directory>
        <div class="container">
            <div class="ag-filter-rail" aria-label="Filter frameworks by need">
                <strong>Browse by need</strong>
                <button class="is-active" type="button" data-framework-filter="all" aria-pressed="true">All</button>
                @foreach($availableCategories as $category)
                    <button type="button" data-framework-filter="{{ $category }}" aria-pressed="false">{{ $categoryLabels[$category] ?? str($category)->replace('-', ' ')->title() }}</button>
                @endforeach
            </div>

            <div class="ag-framework-directory">
                @foreach($frameworks as $framework)
                    <article class="ag-framework-record {{ $loop->first ? 'is-open' : '' }}" data-framework-record data-categories="{{ implode(' ', $framework['categories'] ?? []) }}">
                        <button class="ag-framework-record__summary" type="button" data-framework-toggle aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                            <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                            <h2>{{ $framework['title'] }}</h2>
                            <p>{{ $framework['description'] }}</p>
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div class="ag-framework-record__detail">
                            <div>
                                <i class="bi bi-people" aria-hidden="true"></i>
                                <h3>Best for</h3>
                                <p>{{ $framework['purpose'] ?: $framework['description'] }}</p>
                            </div>
                            <div>
                                <i class="bi bi-shield-check" aria-hidden="true"></i>
                                <h3>What it helps establish</h3>
                                <ul>
                                    @foreach(collect($framework['outputs'] ?? [])->take(5) as $output)<li>{{ $output }}</li>@endforeach
                                </ul>
                            </div>
                            <div>
                                <h3>Take the next step</h3>
                                <p>See how {{ $framework['short'] }} can be tailored to your organisation.</p>
                                <a class="ag-button ag-button--gold" href="{{ $framework['href'] }}">Explore {{ $framework['short'] }} <span aria-hidden="true">&rarr;</span></a>
                            </div>
                        </div>
                    </article>
                @endforeach
                <p class="ag-empty-state" data-framework-empty hidden>No published frameworks match this category yet.</p>
            </div>
        </div>
    </section>

    <section class="ag-section ag-section--navy ag-obligation-map" data-framework-map>
        <div class="container ag-obligation-map__grid">
            <div>
                <p class="ag-eyebrow">{{ $mapping['eyebrow'] ?? 'Align. Simplify. Act.' }}</p>
                <h2>{{ $mapping['title'] ?? 'One system. Multiple obligations.' }}</h2>
                <p>{{ $mapping['intro'] ?? 'Different standards often ask for the same underlying disciplines. We map them into one practical control system so your team can focus on what matters.' }}</p>
                <a class="ag-text-link ag-text-link--light" href="/contact-us">See how it works <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="ag-obligation-map__selector" role="tablist" aria-label="Framework mapping examples">
                @foreach($frameworks->take(6) as $framework)
                    <button class="{{ $loop->first ? 'is-active' : '' }}" type="button" data-map-framework aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $framework['short'] }}</button>
                @endforeach
            </div>
            <div class="ag-obligation-map__outcomes">
                <article><i class="bi bi-person-check" aria-hidden="true"></i><div><h3>Clear ownership</h3><p>Roles and accountability are defined and visible.</p></div></article>
                <article><i class="bi bi-layers" aria-hidden="true"></i><div><h3>Unified controls</h3><p>Common controls reduce duplication and effort.</p></div></article>
                <article><i class="bi bi-clipboard2-check" aria-hidden="true"></i><div><h3>Audit-ready evidence</h3><p>Consistent evidence supports confident assurance.</p></div></article>
            </div>
        </div>
    </section>

    <section class="ag-cta">
        <div class="container ag-cta__inner">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <div><h2>{{ $cta['title'] ?? 'Ready to strengthen your system?' }}</h2><p>{{ $cta['body'] ?? 'Book a consultation to discuss your goals, challenges and next steps.' }}</p></div>
            <a class="ag-button ag-button--primary" href="{{ data_get($cta, 'buttons.0.href', '/contact-us') }}">{{ data_get($cta, 'buttons.0.label', 'Book a consultation') }} <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
@endsection
