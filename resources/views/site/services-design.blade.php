@extends('layouts.site')

@section('body_class', 'corporate-site corporate-services')
@section('title', ($page->seo['metaTitle'] ?? 'Compliance Services | Archive GRC Consultants'))
@section('meta_description', $page->seo['metaDescription'] ?? 'Find the compliance service that matches your current pressure point.')

@php
    $services = [
        ['title' => 'Gap Assessment', 'short' => 'Know what is missing', 'sentence' => 'We are not sure where we stand', 'meta' => 'When the current state is unclear', 'body' => 'A structured review of documents, records, controls, and practices against the selected framework, ending with a plain action plan.', 'outputs' => ['Current-state review', 'Gap list', 'Priority plan'], 'href' => '/services/gap-assessment'],
        ['title' => 'Risk Documentation', 'short' => 'Structure control evidence', 'sentence' => 'Our risks and documents are messy', 'meta' => 'When records and controls are scattered', 'body' => 'Clean up risk registers, obligations, controls, action tracking, and the evidence needed to prove control.', 'outputs' => ['Risk register', 'Control map', 'Action tracker'], 'href' => '/services/risk-documentation'],
        ['title' => 'Implementation Support', 'short' => 'Build the working system', 'sentence' => 'We need to build the system', 'meta' => 'When the system needs to be built', 'body' => 'Build the policies, procedures, forms, registers, responsibilities, and review routines needed to operate the framework.', 'outputs' => ['Policies', 'Registers', 'Review rhythm'], 'href' => '/services/implementation-support'],
        ['title' => 'Internal Audit', 'short' => 'Test readiness', 'sentence' => 'We need to test readiness', 'meta' => 'When readiness must be tested', 'body' => 'Plan and run practical audits that surface findings, owner actions, and closure evidence before external review.', 'outputs' => ['Audit plan', 'Findings report', 'Closure evidence'], 'href' => '/services/internal-audit'],
        ['title' => 'Certification Audit Support', 'short' => 'Prepare for review', 'sentence' => 'Our audit is coming soon', 'meta' => 'When the audit date is close', 'body' => 'Organise evidence packs, brief process owners, support audit activity, and respond to findings with clarity.', 'outputs' => ['Evidence pack', 'Owner briefing', 'Finding response'], 'href' => '/services/certification-audit-support'],
        ['title' => 'Ongoing Maintenance', 'short' => 'Keep it alive', 'sentence' => 'We are already certified', 'meta' => 'When certification must stay alive', 'body' => 'Keep documents, records, actions, reviews, audits, and evidence current between formal reviews.', 'outputs' => ['Maintenance calendar', 'Evidence checks', 'Update support'], 'href' => '/services/ongoing-maintenance'],
    ];
@endphp

@section('content')
    <!-- Legacy seeded copy retained for content continuity: Start with your current sentence. A route, not a pile of service cards. -->
    <section class="corporate-hero">
        <div class="container corporate-hero__grid">
            <div>
                <p class="corp-kicker">Compliance services</p>
                <h1>Find the right support for your current pressure point.</h1>
                <p class="corp-lead">Begin with the problem you recognise. We will connect it to a practical service, clear deliverables and a defined next step.</p>
                <a class="corp-button corp-button--primary" href="#decision-guide">Match your needs</a>
            </div>
            <aside class="service-index" aria-label="Consulting service index">
                <p>Six connected service areas</p>
                <ol>
                    @foreach ($services as $service)
                        <li><span>{{ sprintf('%02d', $loop->iteration) }}</span><a href="{{ route('site.page', ['slug' => ltrim($service['href'], '/')]) }}">{{ $service['title'] }}</a></li>
                    @endforeach
                </ol>
            </aside>
        </div>
    </section>

    <section class="corp-section corp-section--soft" id="decision-guide">
        <div class="container service-decision" data-content-picker>
            <div>
                <p class="corp-kicker">Service decision guide</p>
                <h2>Start with your current situation.</h2>
                <p class="corp-intro">Choose the statement that sounds familiar. The guide will show the most relevant service and its practical outputs.</p>
                <div class="decision-list">
                    @foreach ($services as $service)
                        <button
                            class="decision-button {{ $loop->first ? 'is-active' : '' }}"
                            type="button"
                            data-pick
                            data-title="{{ $service['title'] }}"
                            data-meta="{{ $service['meta'] }}"
                            data-body="{{ $service['body'] }}"
                            data-out1="{{ $service['outputs'][0] }}"
                            data-out2="{{ $service['outputs'][1] }}"
                            data-out3="{{ $service['outputs'][2] }}"
                            data-href="{{ route('site.page', ['slug' => ltrim($service['href'], '/')]) }}"
                        ><span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $service['sentence'] }}</button>
                    @endforeach
                </div>
            </div>

            <article class="decision-output">
                <p class="corp-kicker" data-pick-meta></p>
                <h3 data-pick-title></h3>
                <p data-pick-body></p>
                <div class="output-list" aria-label="Service deliverables">
                    <span data-pick-output></span>
                    <span data-pick-output></span>
                    <span data-pick-output></span>
                </div>
                <a class="corp-button corp-button--primary" data-pick-link href="{{ route('site.page', ['slug' => 'services/gap-assessment']) }}">Explore this service</a>
            </article>
        </div>
    </section>

    <section class="corp-section" id="lifecycle">
        <div class="container">
            <div class="corp-heading">
                <div><p class="corp-kicker">Service lifecycle</p><h2>A connected route from review to maintenance.</h2></div>
                <p>Each service can stand alone. Together, they support the full path from understanding the gap to keeping evidence current.</p>
            </div>
            <div class="service-lifecycle">
                @foreach ($services as $service)
                    <a href="{{ route('site.page', ['slug' => ltrim($service['href'], '/')]) }}">
                        <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                        <div><h3>{{ $service['title'] }}</h3><p>{{ $service['short'] }}.</p></div>
                        <b aria-hidden="true">&rarr;</b>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="corp-final-cta">
        <div class="container corp-final-cta__inner">
            <div><p class="corp-kicker">A focused starting point</p><h2>Not every organisation needs every service.</h2><p>Send the framework, deadline and current state. We will recommend a practical place to begin.</p></div>
            <a class="corp-button corp-button--light" href="{{ route('site.page', 'contact-us') }}">Get a recommendation</a>
        </div>
    </section>
@endsection
