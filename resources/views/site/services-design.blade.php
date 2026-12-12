@extends('layouts.site')

@section('body_class', 'ag-public-page ag-services')
@section('title', ($page->seo['metaTitle'] ?? 'Services').' | Achieve GRC Consultants')
@section('meta_description', $page->seo['metaDescription'] ?? 'Practical GRC services shaped around your organisation.')

@php
    $sections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true);
    $hero = $sections->firstWhere('type', 'hero') ?? [];
    $grid = $sections->firstWhere('type', 'cardGrid') ?? [];
    $process = $sections->firstWhere('type', 'processTimeline') ?? [];
    $cta = $sections->firstWhere('type', 'cta') ?? [];
    $services = collect($services ?? $siteServices)->map(fn ($service) => is_array($service) ? $service : $service->presentation())->values();
    $processDescriptions = collect($process['steps'] ?? [])->pluck('description')->values();
    $pdca = [
        ['title' => 'Plan', 'letter' => 'P', 'description' => $processDescriptions->get(0, 'Understand context, stakeholders and objectives.'), 'items' => ['Stakeholder alignment', 'Current-state assessment', 'Risk and compliance priorities']],
        ['title' => 'Do', 'letter' => 'D', 'description' => $processDescriptions->get(1, 'Implement controls, documentation and capability.'), 'items' => ['Practical controls', 'Clear documentation', 'Owner capability']],
        ['title' => 'Check', 'letter' => 'C', 'description' => $processDescriptions->get(2, 'Monitor performance and test whether the system works.'), 'items' => ['Evidence review', 'Internal audit', 'Performance monitoring']],
        ['title' => 'Act', 'letter' => 'A', 'description' => $processDescriptions->get(3, 'Close gaps and strengthen the system continuously.'), 'items' => ['Corrective actions', 'Management review', 'Continual improvement']],
    ];
@endphp

@section('content')
    <section class="ag-hero ag-hero--inner">
        <div class="container ag-hero__grid">
            <div class="ag-hero__copy" data-reveal>
                <p class="ag-eyebrow">{{ $hero['eyebrow'] ?? 'Practical GRC support' }}</p>
                <h1>{{ $hero['title'] ?? 'Practical GRC support, shaped around you.' }}</h1>
                <p class="ag-lead">{{ $hero['subtitle'] ?? 'We help organisations build, strengthen and sustain governance, risk and compliance systems that are practical, proportionate and audit-ready.' }}</p>
                <div class="ag-actions"><a class="ag-button ag-button--primary" href="#service-explorer">Find the right service <span aria-hidden="true">&rarr;</span></a></div>
            </div>
            <figure class="ag-hero__art" data-reveal>
                <img src="{{ asset('assets/images/services-hero.png') }}" alt="A gold pathway through assess, design, implement and improve stages">
            </figure>
        </div>
    </section>

    <section class="ag-section" id="service-explorer" data-service-explorer>
        <div class="container">
            <div class="ag-section-heading ag-section-heading--center" data-reveal>
                <p class="ag-eyebrow">{{ $grid['eyebrow'] ?? 'Services' }}</p>
                <h2>{{ $grid['title'] ?? 'Where do you need support?' }}</h2>
                <p>{{ $grid['intro'] ?? 'Choose a service to see the practical outcomes and a typical pathway.' }}</p>
            </div>
            <div class="ag-service-explorer">
                <div class="ag-service-explorer__tabs" role="tablist" aria-label="Consulting services">
                    @foreach($services as $service)
                        <button class="{{ $loop->first ? 'is-active' : '' }}" type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="service-panel-{{ $service['slug'] }}" data-service-tab="{{ $service['slug'] }}">
                            <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                            <i @class(['bi', 'bi-compass' => $loop->iteration === 1, 'bi-clipboard2-check' => $loop->iteration === 2, 'bi-shield-check' => $loop->iteration === 3, 'bi-headset' => $loop->iteration > 3]) aria-hidden="true"></i>
                            <strong>{{ $service['title'] }}</strong>
                            <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                        </button>
                    @endforeach
                </div>
                <div class="ag-service-explorer__panels">
                    @foreach($services as $service)
                        <article id="service-panel-{{ $service['slug'] }}" class="ag-service-panel {{ $loop->first ? 'is-active' : '' }}" role="tabpanel" data-service-panel="{{ $service['slug'] }}" @unless($loop->first) hidden @endunless>
                            <p class="ag-eyebrow">{{ $service['meta'] }}</p>
                            <h3>{{ $service['title'] }}</h3>
                            <p class="ag-service-panel__lead">{{ $service['body'] ?? $service['description'] }}</p>
                            <div class="ag-service-outcomes">
                                @foreach(collect($service['outputs'] ?? [])->take(3) as $output)
                                    <div><i class="bi bi-check2-circle" aria-hidden="true"></i><strong>{{ $output }}</strong><span>Clear, practical and ready to use.</span></div>
                                @endforeach
                            </div>
                            <div class="ag-pathway">
                                <p>Typical pathway</p>
                                @foreach(['Assess', 'Design', 'Implement', 'Handover'] as $stage)<span><b>{{ $loop->iteration }}</b>{{ $stage }}</span>@endforeach
                            </div>
                            <a class="ag-text-link" href="{{ $service['href'] }}">Discuss this service <span aria-hidden="true">&rarr;</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="ag-section ag-section--soft ag-pdca-studio" data-pdca-studio>
        <div class="container">
            <div class="ag-section-heading ag-section-heading--center">
                <p class="ag-eyebrow">Our approach</p>
                <h2>A continuous improvement partnership.</h2>
            </div>
            <div class="ag-pdca-studio__grid">
                <div class="ag-pdca-wheel" role="tablist" aria-label="Plan Do Check Act phases">
                    <img src="{{ asset('assets/images/achieve-grc-logo-crop.png') }}" alt="" aria-hidden="true">
                    @foreach($pdca as $phase)
                        <button class="ag-pdca-wheel__button ag-pdca-wheel__button--{{ strtolower($phase['title']) }} {{ $loop->first ? 'is-active' : '' }}" type="button" role="tab" data-pdca-studio-tab="{{ strtolower($phase['title']) }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"><span>{{ $phase['letter'] }}</span><small>{{ $phase['title'] }}</small></button>
                    @endforeach
                </div>
                <div class="ag-pdca-studio__panels">
                    @foreach($pdca as $phase)
                        <article class="{{ $loop->first ? 'is-active' : '' }}" data-pdca-studio-panel="{{ strtolower($phase['title']) }}" @unless($loop->first) hidden @endunless>
                            <p class="ag-eyebrow">{{ $phase['title'] }}</p>
                            <h3>{{ $phase['description'] }}</h3>
                            <ul>@foreach($phase['items'] as $item)<li><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ $item }}</li>@endforeach</ul>
                            <a class="ag-text-link" href="/contact-us">Explore this phase <span aria-hidden="true">&rarr;</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="ag-principles ag-principles--icons">
        <div class="container ag-principles__grid">
            <p><i class="bi bi-people" aria-hidden="true"></i><span><strong>Practical advice</strong> that fits the real world</span></p>
            <p><i class="bi bi-clipboard2-check" aria-hidden="true"></i><span><strong>Clear ownership</strong> at every level</span></p>
            <p><i class="bi bi-shield-check" aria-hidden="true"></i><span><strong>Audit-ready evidence</strong> you can rely on</span></p>
        </div>
    </section>

    <section class="ag-cta ag-cta--navy">
        <div class="container ag-cta__inner">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <div><h2>{{ $cta['title'] ?? 'Ready to strengthen your GRC system?' }}</h2><p>{{ $cta['body'] ?? 'Book a consultation to discuss your goals, challenges and next steps.' }}</p></div>
            <a class="ag-button ag-button--gold" href="{{ data_get($cta, 'buttons.0.href', '/contact-us') }}">{{ data_get($cta, 'buttons.0.label', 'Book a consultation') }} <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>
@endsection
