@extends('layouts.site')

@section('body_class', 'corporate-site corporate-frameworks')
@section('title', isset($page) ? (($page->seo['metaTitle'] ?? $page->title).' | '.config('app.name')) : 'Standards & Frameworks | Archive GRC Consultants')
@section('meta_description', isset($page) ? ($page->seo['metaDescription'] ?? '') : 'Explore practical support for ISO, NDIS, and Aged Care frameworks.')

@php
    $frameworks = [
        ['slug' => 'iso-9001', 'title' => 'ISO 9001', 'meta' => 'Quality management', 'body' => 'Support focuses on process control, customer requirements, document control, internal audit, corrective action, and management review.', 'outputs' => ['Process maps', 'Document control', 'Internal audit', 'Management review', 'Action tracking']],
        ['slug' => 'iso-14001', 'title' => 'ISO 14001', 'meta' => 'Environmental management', 'body' => 'Support focuses on aspects and impacts, legal obligations, operational controls, monitoring, emergency planning, and improvement objectives.', 'outputs' => ['Aspect register', 'Legal obligations', 'Controls', 'Monitoring', 'Objectives']],
        ['slug' => 'iso-45001', 'title' => 'ISO 45001', 'meta' => 'Health and safety management', 'body' => 'Support focuses on hazards, risk controls, consultation, incidents, competence, contractors, operational controls, and audit evidence.', 'outputs' => ['Hazard controls', 'Consultation', 'Incident learning', 'Competence', 'Contractors']],
        ['slug' => 'ndis-practice-standards', 'title' => 'NDIS Practice Standards', 'meta' => 'Registration and safeguards', 'body' => 'Support focuses on policy evidence, participant safeguards, incidents, complaints, risk processes, practice evidence, and readiness mapping.', 'outputs' => ['Safeguards', 'Policy evidence', 'Incidents', 'Complaints', 'Practice proof']],
        ['slug' => 'aged-care-quality-standards', 'title' => 'Aged Care Quality Standards', 'meta' => 'Quality review readiness', 'body' => 'Support focuses on governance, policy refresh, evidence organisation, improvement actions, reviews, and ongoing compliance rhythm.', 'outputs' => ['Governance', 'Policy refresh', 'Evidence files', 'Improvement actions', 'Review rhythm']],
    ];
    $coverageServices = [
        ['id' => 'gap-assessment', 'title' => 'Gap Assessment', 'description' => 'Compare current evidence and practices against the selected framework.', 'href' => route('site.page', ['slug' => 'services/gap-assessment'])],
        ['id' => 'risk-documentation', 'title' => 'Risk Documentation', 'description' => 'Structure risk, obligations, controls and action tracking.', 'href' => route('site.page', ['slug' => 'services/risk-documentation'])],
        ['id' => 'implementation', 'title' => 'Implementation Support', 'description' => 'Build the policies, controls, registers and operating routines the framework needs.', 'href' => route('site.page', ['slug' => 'services/implementation-support'])],
        ['id' => 'internal-audit', 'title' => 'Internal Audit', 'description' => 'Test the system and surface useful findings before external review.', 'href' => route('site.page', ['slug' => 'services/internal-audit'])],
        ['id' => 'certification', 'title' => 'Certification Support', 'description' => 'Prepare evidence, owners and responses for certification activity.', 'href' => route('site.page', ['slug' => 'services/certification-audit-support'])],
        ['id' => 'maintenance', 'title' => 'Ongoing Maintenance', 'description' => 'Keep documents, evidence, reviews and actions current after assurance.', 'href' => route('site.page', ['slug' => 'services/ongoing-maintenance'])],
    ];
    $coverageStandards = [
        ['id' => 'iso-9001', 'title' => 'ISO 9001', 'description' => 'Quality management support across process control, evidence, audit and improvement.', 'services' => ['gap-assessment', 'implementation', 'internal-audit', 'certification', 'maintenance'], 'href' => route('site.page', ['slug' => 'frameworks/iso-9001'])],
        ['id' => 'iso-14001', 'title' => 'ISO 14001', 'description' => 'Environmental management support covering obligations, controls, monitoring and assurance.', 'services' => ['gap-assessment', 'risk-documentation', 'implementation', 'internal-audit', 'maintenance'], 'href' => route('site.page', ['slug' => 'frameworks/iso-14001'])],
        ['id' => 'iso-45001', 'title' => 'ISO 45001', 'description' => 'Health and safety system support across hazards, controls, consultation and audit evidence.', 'services' => ['gap-assessment', 'risk-documentation', 'implementation', 'internal-audit', 'certification'], 'href' => route('site.page', ['slug' => 'frameworks/iso-45001'])],
        ['id' => 'ndis', 'title' => 'NDIS Practice Standards', 'description' => 'Provider governance, safeguards, policy evidence and readiness support.', 'services' => ['gap-assessment', 'risk-documentation', 'implementation', 'internal-audit'], 'href' => route('site.page', ['slug' => 'frameworks/ndis-practice-standards'])],
        ['id' => 'aged-care', 'title' => 'Aged Care Quality Standards', 'description' => 'Governance, policy refresh, evidence organisation and ongoing review support.', 'services' => ['gap-assessment', 'implementation', 'internal-audit', 'maintenance'], 'href' => route('site.page', ['slug' => 'frameworks/aged-care-quality-standards'])],
    ];
@endphp

@section('content')
    <!-- Legacy seeded copy retained for content continuity: Standards shown as connected systems, not acronyms. -->
    <section class="corporate-hero">
        <div class="container corporate-hero__grid">
            <div>
                <p class="corp-kicker">Standards and frameworks</p>
                <h1>Translate complex requirements into a system your team can run.</h1>
                <p class="corp-lead">We connect framework obligations to clear owners, practical controls and evidence that stands up to review.</p>
                <a class="corp-button corp-button--primary" href="#standard-focus">Explore framework support</a>
            </div>
            <aside class="framework-summary" aria-label="Framework support approach">
                <p>Our framework approach</p>
                <dl>
                    <div><dt>01</dt><dd><strong>Translate</strong><span>Clarify obligations</span></dd></div>
                    <div><dt>02</dt><dd><strong>Build</strong><span>Implement controls</span></dd></div>
                    <div><dt>03</dt><dd><strong>Assure</strong><span>Test the evidence</span></dd></div>
                    <div><dt>04</dt><dd><strong>Maintain</strong><span>Keep it current</span></dd></div>
                </dl>
            </aside>
        </div>
    </section>

    <section class="corp-section corp-section--soft" id="standard-focus">
        <div class="container framework-selector" data-content-picker>
            <div>
                <p class="corp-kicker">Framework focus</p>
                <h2>See what each standard requires in practice.</h2>
                <p class="corp-intro">Select a framework to review its operational focus and the evidence your organisation will need to make visible.</p>
                <div class="framework-tabs" role="list" aria-label="Supported frameworks">
                    @foreach ($frameworks as $framework)
                        <button
                            class="framework-tab {{ $selectedFramework === $framework['slug'] ? 'is-active' : '' }}"
                            type="button"
                            data-pick
                            data-title="{{ $framework['title'] }}"
                            data-meta="{{ $framework['meta'] }}"
                            data-body="{{ $framework['body'] }}"
                            data-out1="{{ $framework['outputs'][0] }}"
                            data-out2="{{ $framework['outputs'][1] }}"
                            data-out3="{{ $framework['outputs'][2] }}"
                            data-out4="{{ $framework['outputs'][3] }}"
                            data-out5="{{ $framework['outputs'][4] }}"
                            data-href="{{ route('site.page', ['slug' => 'frameworks/'.$framework['slug']]) }}"
                        ><span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $framework['title'] }}</button>
                    @endforeach
                </div>
            </div>

            <article class="framework-output">
                <p class="corp-kicker" data-pick-meta></p>
                <h3 data-pick-title></h3>
                <p data-pick-body></p>
                <div class="evidence-list" aria-label="Typical framework evidence">
                    @for ($index = 0; $index < 5; $index++)
                        <span data-pick-output></span>
                    @endfor
                </div>
                <a class="corp-button corp-button--primary" data-pick-link href="{{ route('site.page', ['slug' => 'frameworks/'.$selectedFramework]) }}">View framework support</a>
            </article>
        </div>
    </section>

    <section class="corp-section" id="evidence">
        <div class="container">
            <div class="corp-heading">
                <div><p class="corp-kicker">Evidence map</p><h2>Every framework becomes a clear proof trail.</h2></div>
                <p>See the practical work behind certification or readiness without turning the project into a clause-by-clause exercise.</p>
            </div>
            <div class="evidence-process">
                <article><span>01</span><h3>Translate</h3><p>Turn requirements into plain-language obligations, owners, controls and records.</p></article>
                <article><span>02</span><h3>Collect</h3><p>Find current policies, procedures, registers, reviews, reports and evidence.</p></article>
                <article><span>03</span><h3>Build</h3><p>Create or improve missing system pieces without adding pointless paperwork.</p></article>
                <article><span>04</span><h3>Assure</h3><p>Use internal audit, action tracking and reviews to keep evidence ready.</p></article>
            </div>
            <x-coverage-explorer :standards="$coverageStandards" :services="$coverageServices" />
        </div>
    </section>

    <section class="corp-final-cta">
        <div class="container corp-final-cta__inner">
            <div><p class="corp-kicker">Framework support</p><h2>Ask for support by framework and deadline.</h2><p>Share the framework, current state and target date. We will connect the requirements directly to the services you need.</p></div>
            <a class="corp-button corp-button--light" href="{{ route('site.page', 'contact-us') }}">Discuss a framework</a>
        </div>
    </section>
@endsection
