@extends('layouts.site')

@section('body_class', 'ag-public-page ag-home')
@section('title', $page->seo['metaTitle'] ?? 'Achieve GRC Consultants')
@section('meta_description', $page->seo['metaDescription'] ?? 'Practical governance, risk and compliance systems that protect what matters.')

@php
    $sections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true);
    $hero = $sections->firstWhere('type', 'hero') ?? [];
    $trust = $sections->firstWhere('id', 'home-trust-strip') ?? [];
    $servicesOverview = $sections->firstWhere('type', 'cardGrid') ?? [];
    $about = $sections->firstWhere('id', 'home-why-showcase') ?? [];
    $frameworksOverview = $sections->firstWhere('id', 'home-framework-constellation') ?? [];
    $process = $sections->firstWhere('type', 'processTimeline') ?? [];
    $contact = $sections->firstWhere('type', 'contactForm') ?? [];
    $processDescriptions = collect($process['steps'] ?? [])->pluck('description')->values();
    $pdca = [
        ['title' => 'Plan', 'letter' => 'P', 'description' => $processDescriptions->get(0, 'Understand context, obligations and objectives.')],
        ['title' => 'Do', 'letter' => 'D', 'description' => $processDescriptions->get(1, 'Implement practical controls and build capability.')],
        ['title' => 'Check', 'letter' => 'C', 'description' => $processDescriptions->get(2, 'Monitor performance and evaluate results.')],
        ['title' => 'Act', 'letter' => 'A', 'description' => $processDescriptions->get(3, 'Improve processes and strengthen controls.')],
    ];
@endphp

@section('content')
    <section class="ag-hero ag-hero--home">
        <div class="container ag-hero__grid">
            <div class="ag-hero__copy" data-reveal>
                <p class="ag-eyebrow">{{ $hero['eyebrow'] ?? 'Governance. Risk. Compliance.' }}</p>
                <h1>{{ $hero['title'] ?? 'Helping organisations turn compliance obligations into practical systems.' }}</h1>
                <p class="ag-lead">{{ $hero['subtitle'] ?? 'Achieve GRC Consultants partners with organisations to build governance, risk and compliance systems that are practical, proportionate and audit-ready.' }}</p>
                <p class="ag-assurance">Clear ownership. Effective controls. Confident audits.</p>
                <div class="ag-actions">
                    <a class="ag-button ag-button--primary" href="{{ data_get($hero, 'buttons.0.href', '/contact-us') }}">{{ data_get($hero, 'buttons.0.label', 'Book a consultation') }} <span aria-hidden="true">&rarr;</span></a>
                    @if(data_get($hero, 'buttons.1.label'))
                        <a class="ag-text-link" href="{{ data_get($hero, 'buttons.1.href', '/about-us') }}">{{ data_get($hero, 'buttons.1.label') }} <span aria-hidden="true">&rarr;</span></a>
                    @endif
                </div>
            </div>
            <figure class="ag-hero__art" data-reveal>
                <img src="{{ asset('assets/images/home-grc-hero.png') }}" alt="Architectural pillars representing governance, risk, compliance and assurance">
            </figure>
        </div>
    </section>

    <section class="ag-principles" aria-label="Our consulting principles">
        <div class="container ag-principles__grid">
            @forelse (collect($trust['items'] ?? []) as $item)
                <p>{{ $item['title'] ?? '' }}</p>
            @empty
                <p>Practical advice that fits the real world</p>
                <p>Clear ownership at every level</p>
                <p>Audit-ready evidence you can rely on</p>
            @endforelse
        </div>
    </section>

    <section class="ag-section ag-home-gateways">
        <div class="container ag-gateway-grid">
            <article class="ag-gateway" data-reveal>
                <i class="bi bi-people" aria-hidden="true"></i>
                <p class="ag-eyebrow">{{ $servicesOverview['eyebrow'] ?? 'Practical support' }}</p>
                <h2>{{ $servicesOverview['title'] ?? 'Services' }}</h2>
                <p>{{ $servicesOverview['intro'] ?? 'Assess, implement, audit and maintain practical governance, risk and compliance systems.' }}</p>
                <a class="ag-text-link" href="/services">Explore services <span aria-hidden="true">&rarr;</span></a>
            </article>
            <article class="ag-gateway" data-reveal>
                <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                <p class="ag-eyebrow">{{ $frameworksOverview['eyebrow'] ?? 'Standards made practical' }}</p>
                <h2>{{ $frameworksOverview['title'] ?? 'Frameworks' }}</h2>
                <p>{{ $frameworksOverview['intro'] ?? 'Build systems that meet ISO and industry requirements without unnecessary complexity.' }}</p>
                <a class="ag-text-link" href="/frameworks">Explore frameworks <span aria-hidden="true">&rarr;</span></a>
            </article>
        </div>
    </section>

    <section class="ag-section ag-section--soft">
        <div class="container ag-about-preview">
            <div data-reveal>
                <p class="ag-eyebrow">{{ $about['eyebrow'] ?? 'About Achieve GRC' }}</p>
                <h2>{{ $about['title'] ?? 'Practical systems. Confident outcomes.' }}</h2>
                <p>{{ $about['body'] ?? 'We provide practical guidance and hands-on support so organisations can meet obligations, strengthen controls and be ready when it matters.' }}</p>
                <a class="ag-text-link" href="{{ $about['href'] ?? '/about-us' }}">{{ $about['linkLabel'] ?? 'Learn more about us' }} <span aria-hidden="true">&rarr;</span></a>
            </div>
            <img src="{{ asset('assets/images/about-hero.png') }}" alt="Achieve GRC brand mark representing clarity and progress" loading="lazy" data-reveal>
        </div>
    </section>

    <section class="ag-section ag-section--navy ag-pdca" data-pdca>
        <div class="container">
            <div class="ag-section-heading ag-section-heading--center" data-reveal>
                <p class="ag-eyebrow">{{ $process['eyebrow'] ?? 'Continuous improvement' }}</p>
                <h2>{{ $process['title'] ?? 'A better system, every cycle.' }}</h2>
                <p>{{ $process['intro'] ?? 'The official ISO Plan–Do–Check–Act cycle keeps your management system useful, measurable and current.' }}</p>
            </div>
            <div class="ag-pdca__steps" role="tablist" aria-label="Plan Do Check Act cycle">
                @foreach ($pdca as $stage)
                    <button class="ag-pdca__step {{ $loop->first ? 'is-active' : '' }}" type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-pdca-step>
                        <span>{{ $stage['letter'] }}</span>
                        <strong>{{ $stage['title'] }}</strong>
                        <small>{{ $stage['description'] }}</small>
                    </button>
                @endforeach
            </div>
            <div class="ag-pdca__return" aria-hidden="true"><span>Continual improvement</span></div>
        </div>
    </section>

    <section class="ag-cta">
        <div class="container ag-cta__inner">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <div>
                <h2>{{ $contact['title'] ?? 'Ready to strengthen your GRC system?' }}</h2>
                <p>{{ $contact['body'] ?? 'Book a consultation to discuss your goals, challenges and next steps.' }}</p>
            </div>
            <a class="ag-button ag-button--primary" href="/contact-us">{{ $contact['submitLabel'] ?? 'Book a consultation' }} <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
@endsection
