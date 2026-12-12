@extends('layouts.site')

@section('body_class', 'ag-public-page ag-about')
@section('title', ($page->seo['metaTitle'] ?? 'About Us').' | Achieve GRC Consultants')
@section('meta_description', $page->seo['metaDescription'] ?? 'Learn how Achieve GRC Consultants turns obligations into practical systems and confident outcomes.')

@php
    $sections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true);
    $hero = $sections->firstWhere('type', 'hero') ?? [];
    $story = $sections->firstWhere('id', 'about-story') ?? [];
    $values = $sections->firstWhere('id', 'about-values') ?? [];
    $partnership = $sections->firstWhere('id', 'about-partnership') ?? $sections->firstWhere('type', 'processTimeline') ?? [];
    $contact = $sections->firstWhere('type', 'contactForm') ?? [];
    $storyItems = $story['items'] ?? [
        ['title' => 'Listen', 'description' => 'We start by understanding your context, obligations, pressures and priorities.'],
        ['title' => 'Translate', 'description' => 'We interpret obligations through a practical lens—identifying what matters, what is material and what will make the biggest difference.'],
        ['title' => 'Embed', 'description' => 'We build clear ownership, useful evidence and routines that work in the real world.'],
    ];
    $principles = $values['features'] ?? $values['items'] ?? [
        ['title' => 'Practical by design', 'description' => 'We focus on what is necessary and proportionate—creating systems that work in the real world.'],
        ['title' => 'Clear ownership', 'description' => 'We define roles, clarify responsibilities and build confidence.'],
        ['title' => 'Built to last', 'description' => 'We embed systems that adapt, improve and stand up to change.'],
    ];
    $partnerSteps = $partnership['steps'] ?? [
        ['title' => 'Understand context', 'description' => 'We learn your business, risks, obligations and priorities.'],
        ['title' => 'Shape the system', 'description' => 'We design practical frameworks and controls aligned to your context.'],
        ['title' => 'Build capability', 'description' => 'We implement, document and equip your people to succeed.'],
        ['title' => 'Improve continuously', 'description' => 'We monitor, review and refine to keep your system effective.'],
    ];
@endphp

@section('content')
    <section class="ag-hero ag-hero--inner">
        <div class="container ag-hero__grid">
            <div class="ag-hero__copy" data-reveal>
                <p class="ag-eyebrow">{{ $hero['eyebrow'] ?? 'About Achieve GRC' }}</p>
                <h1>{{ $hero['title'] ?? 'Protecting what matters through practical compliance.' }}</h1>
                <p class="ag-lead">{{ $hero['subtitle'] ?? 'Achieve GRC turns governance, risk and compliance obligations into clear systems and confident decisions—so your organisation can move forward with assurance.' }}</p>
                <div class="ag-actions">
                    <a class="ag-button ag-button--primary" href="/contact-us">Book a consultation <span aria-hidden="true">&rarr;</span></a>
                    <a class="ag-text-link" href="/services">Our services <span aria-hidden="true">&rarr;</span></a>
                </div>
            </div>
            <figure class="ag-hero__art" data-reveal><img src="{{ asset('assets/images/about-hero.png') }}" alt="Achieve GRC brand sculpture symbolising clarity and progress"></figure>
        </div>
    </section>

    <section class="ag-section ag-story" data-story-tabs>
        <div class="container">
            <div class="ag-section-heading">
                <div><p class="ag-eyebrow">{{ $story['eyebrow'] ?? 'Our story' }}</p><h2>{{ $story['title'] ?? 'Clarity before complexity.' }}</h2></div>
                <p>We build systems for the people who have to operate them, explain them and improve them.</p>
            </div>
            <div class="ag-story__grid">
                <div class="ag-story__tabs" role="tablist" aria-label="Our approach">
                    @foreach($storyItems as $item)
                        <button class="{{ $loop->iteration === 2 ? 'is-active' : '' }}" type="button" role="tab" aria-selected="{{ $loop->iteration === 2 ? 'true' : 'false' }}" data-story-tab="story-{{ $loop->index }}"><span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $item['title'] }}</button>
                    @endforeach
                </div>
                <div class="ag-story__panels">
                    @foreach($storyItems as $item)
                        <article class="{{ $loop->iteration === 2 ? 'is-active' : '' }}" data-story-panel="story-{{ $loop->index }}" @unless($loop->iteration === 2) hidden @endunless>
                            <p class="ag-eyebrow">{{ $item['title'] }}</p>
                            <h3>{{ $item['description'] }}</h3>
                            <ul>
                                <li><i class="bi bi-check2-circle" aria-hidden="true"></i>Clear, proportionate priorities</li>
                                <li><i class="bi bi-check2-circle" aria-hidden="true"></i>Decision-ready outputs</li>
                                <li><i class="bi bi-check2-circle" aria-hidden="true"></i>Practical next steps</li>
                            </ul>
                            <p class="ag-story__outcome">Outcome: your team can see what matters and act with confidence.</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="ag-section ag-section--soft ag-principle-panels" data-principle-panels>
        <div class="container">
            <p class="ag-eyebrow">{{ $values['eyebrow'] ?? 'Our principles' }}</p>
            <h2>{{ $values['title'] ?? 'What guides our work.' }}</h2>
            <div class="ag-principle-panels__grid">
                @foreach($principles as $principle)
                    <button class="{{ $loop->iteration === 2 ? 'is-active' : '' }}" type="button" data-principle-panel aria-expanded="{{ $loop->iteration === 2 ? 'true' : 'false' }}">
                        <i @class(['bi', 'bi-compass' => $loop->iteration === 1, 'bi-person-check' => $loop->iteration === 2, 'bi-shield-check' => $loop->iteration === 3]) aria-hidden="true"></i>
                        <strong>{{ $principle['title'] }}</strong>
                        <span>{{ $principle['description'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    <section class="ag-section ag-partnership" data-partner-steps>
        <div class="container">
            <p class="ag-eyebrow">How we partner</p>
            <h2>A practical path to stronger GRC.</h2>
            <div class="ag-partnership__steps" role="tablist" aria-label="Partnership stages">
                @foreach($partnerSteps as $step)
                    <button class="{{ $loop->first ? 'is-active' : '' }}" type="button" role="tab" data-partner-step="partner-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"><span>{{ $loop->iteration }}</span><strong>{{ $step['title'] }}</strong></button>
                @endforeach
            </div>
            <div class="ag-partnership__panels">
                @foreach($partnerSteps as $step)
                    <article class="{{ $loop->first ? 'is-active' : '' }}" data-partner-panel="partner-{{ $loop->index }}" @unless($loop->first) hidden @endunless>
                        <i class="bi bi-arrow-up-right-circle" aria-hidden="true"></i>
                        <div><h3>{{ $step['title'] }}</h3><p>{{ $step['description'] }}</p></div>
                        <p><strong>Outcome:</strong> a system that fits your organisation and supports confident decision-making.</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="ag-statement">
        <div class="container ag-statement__inner">
            <div><h2>Compliance should strengthen the organisation—not slow it down.</h2><p>Let’s build practical systems that create clarity, reduce risk and support confident decisions.</p></div>
            <a class="ag-button ag-button--light" href="/contact-us">{{ $contact['submitLabel'] ?? 'Book a consultation' }} <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
@endsection
