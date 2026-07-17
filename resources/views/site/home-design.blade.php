@extends('layouts.site')

@section('body_class', 'consulting-home')
@section('title', ($page->seo['metaTitle'] ?? 'Archive GRC Consultants'))
@section('meta_description', $page->seo['metaDescription'] ?? 'Practical cybersecurity governance, risk, compliance, and audit-readiness support.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/home-premium.css') }}?v={{ filemtime(public_path('assets/home-premium.css')) }}">
@endpush

@section('content')
    <!-- Legacy homepage copy retained for content continuity: Compliance work mapped like a living system. Four starting points. One connected pathway. -->
    <section class="home-hero">
        <div class="container home-hero__grid">
            <div class="home-hero__copy">
                <p class="home-kicker">Cybersecurity governance, risk &amp; compliance</p>
                <h1>Build a security program you can operate, prove and trust.</h1>
                <p class="home-lead">We help organisations turn complex compliance obligations into practical controls, clear evidence and confident audit outcomes.</p>
                <div class="home-hero__actions">
                    <a class="home-button home-button--primary" href="{{ route('site.page', 'contact-us') }}">Discuss your requirements</a>
                    <a class="home-text-link" href="{{ route('site.page', 'services') }}">Explore our services <span aria-hidden="true">&rarr;</span></a>
                </div>
                <p class="home-hero__note">Practical advice. Clear ownership. No compliance theatre.</p>
            </div>

            <aside class="assurance-brief" aria-label="Example engagement outcomes">
                <div class="assurance-brief__header">
                    <span>Engagement outcomes</span>
                    <strong>Audit-ready assurance</strong>
                </div>
                <div class="assurance-brief__row">
                    <span class="assurance-brief__number">01</span>
                    <div><strong>Understand the risk</strong><small>Scope, obligations and control gaps</small></div>
                    <span class="assurance-brief__status">Assess</span>
                </div>
                <div class="assurance-brief__row">
                    <span class="assurance-brief__number">02</span>
                    <div><strong>Build the system</strong><small>Policies, controls, owners and routines</small></div>
                    <span class="assurance-brief__status">Implement</span>
                </div>
                <div class="assurance-brief__row">
                    <span class="assurance-brief__number">03</span>
                    <div><strong>Prove it works</strong><small>Evidence, testing and corrective action</small></div>
                    <span class="assurance-brief__status">Assure</span>
                </div>
                <div class="assurance-brief__footer">
                    <span>Clear</span><span>Controlled</span><span>Explainable</span>
                </div>
            </aside>
        </div>
    </section>

    <section class="trust-strip" aria-label="Our consulting principles">
        <div class="container trust-strip__inner">
            <p>Trusted, practical support for</p>
            <ul>
                <li>ISO-aligned programs</li>
                <li>Evidence-led audits</li>
                <li>Risk-based decisions</li>
                <li>Long-term capability</li>
            </ul>
        </div>
    </section>

    <section class="home-proof-strip" aria-label="Archive GRC at a glance">
        <div class="container home-proof-strip__inner">
            <article><strong data-countup>8</strong><span>core GRC service areas</span></article>
            <article><strong data-countup>9</strong><span>supported frameworks</span></article>
            <article><strong data-countup>4</strong><span>clear consulting stages</span></article>
        </div>
    </section>

    <section class="home-section" id="services">
        <div class="container">
            <div class="home-section__heading">
                <div>
                    <p class="home-kicker">Core GRC services</p>
                    <h2>Focused support across your compliance lifecycle.</h2>
                </div>
                <p>Start with the pressure you recognise. We connect each engagement to practical outputs, visible evidence and a clear next step.</p>
            </div>

            <div class="service-list">
                <article class="service-item" id="service-iso-27001">
                    <span>01</span>
                    <h3>ISO 27001 implementation</h3>
                    <p>Scope and build an information security management system that fits the way your organisation works.</p>
                    <ul><li>Gap assessment</li><li>Policy development</li><li>Control implementation</li></ul>
                </article>
                <article class="service-item" id="service-risk-third-party">
                    <span>02</span>
                    <h3>Risk &amp; third-party assurance</h3>
                    <p>Identify material risk, improve decision-making and apply proportionate oversight to critical suppliers.</p>
                    <ul><li>Risk assessments</li><li>Risk registers</li><li>Third-party risk management</li></ul>
                </article>
                <article class="service-item">
                    <span>03</span>
                    <h3>Compliance audits</h3>
                    <p>Test readiness before external review and close findings while there is still time to improve.</p>
                    <ul><li>Internal audit</li><li>Evidence review</li><li>Corrective action support</li></ul>
                </article>
                <article class="service-item">
                    <span>04</span>
                    <h3>Governance consulting</h3>
                    <p>Clarify accountability, reporting and oversight so leaders can govern security with confidence.</p>
                    <ul><li>Governance models</li><li>Control ownership</li><li>Executive reporting</li></ul>
                </article>
                <article class="service-item">
                    <span>05</span>
                    <h3>Security awareness</h3>
                    <p>Give people practical knowledge and clear responsibilities, supported by measurable learning activities.</p>
                    <ul><li>Role-based training</li><li>Awareness programs</li><li>Policy communication</li></ul>
                </article>
                <article class="service-item" id="service-business-continuity">
                    <span>06</span>
                    <h3>Business continuity</h3>
                    <p>Prepare teams to respond, recover and maintain essential services through operational disruption.</p>
                    <ul><li>Impact analysis</li><li>Continuity planning</li><li>Exercises and reviews</li></ul>
                </article>
            </div>

            <a class="home-section__link" href="{{ route('site.page', 'services') }}">View all consulting services <span aria-hidden="true">&rarr;</span></a>
        </div>
    </section>

    <section class="home-section home-section--soft">
        <div class="container why-grid">
            <div class="why-grid__intro">
                <p class="home-kicker">Why Archive GRC</p>
                <h2>A working system, not a pile of documents.</h2>
                <p>Frameworks, services, evidence and outcomes connect to one clear promise: practical systems your team can operate, maintain and explain under audit pressure.</p>
                <a class="home-button home-button--outline" href="{{ route('site.page', 'about-us') }}">How we work</a>
            </div>
            <div class="why-points">
                <article>
                    <span>01</span>
                    <div><h3>Plain-language advice</h3><p>We shorten the distance between a requirement and what your team needs to do next.</p></div>
                </article>
                <article>
                    <span>02</span>
                    <div><h3>Evidence-first delivery</h3><p>Policies, registers, reports, review packs and evidence maps are built to be used—not filed away.</p></div>
                </article>
                <article>
                    <span>03</span>
                    <div><h3>Capability that lasts</h3><p>Clear owners and review routines keep the system current between audits and after certification.</p></div>
                </article>
            </div>
        </div>
    </section>

    @php
        $constellationCategories = [
            'information-security' => 'Information Security',
            'privacy' => 'Privacy',
            'business-continuity' => 'Business Continuity',
            'industry-compliance' => 'Industry Compliance',
        ];
        $constellationStandards = [
            ['id' => 'iso-27001', 'title' => 'ISO/IEC 27001', 'short' => 'ISO/IEC 27001', 'purpose' => 'Establish and continually improve an information security management system built around risk, controls and evidence.', 'categoryLabel' => 'Information Security · Privacy foundation', 'categories' => ['information-security', 'privacy'], 'services' => ['Gap assessment', 'ISMS implementation', 'Internal audit'], 'href' => route('site.page', ['slug' => 'services/implementation-support'])],
            ['id' => 'iso-22301', 'title' => 'ISO 22301', 'short' => 'ISO 22301', 'purpose' => 'Build a business continuity management system that protects critical services and improves recovery readiness.', 'categoryLabel' => 'Business Continuity', 'categories' => ['business-continuity'], 'services' => ['Business impact analysis', 'Continuity planning', 'Exercises and review'], 'href' => route('site.home').'#service-business-continuity'],
            ['id' => 'nist-csf', 'title' => 'NIST Cybersecurity Framework', 'short' => 'NIST CSF', 'purpose' => 'Organise cybersecurity outcomes across governance, identification, protection, detection, response and recovery.', 'categoryLabel' => 'Information Security', 'categories' => ['information-security'], 'services' => ['Current-state assessment', 'Risk documentation', 'Control roadmap'], 'href' => route('site.page', ['slug' => 'services/risk-documentation'])],
            ['id' => 'essential-eight', 'title' => 'Essential Eight', 'short' => 'Essential Eight', 'purpose' => 'Prioritise practical mitigation strategies that reduce exposure to common and material cyber threats.', 'categoryLabel' => 'Information Security', 'categories' => ['information-security'], 'services' => ['Maturity assessment', 'Implementation planning', 'Evidence review'], 'href' => route('site.page', ['slug' => 'services/implementation-support'])],
            ['id' => 'iso-9001', 'title' => 'ISO 9001', 'short' => 'ISO 9001', 'purpose' => 'Create a quality management system focused on reliable processes, customer requirements and continual improvement.', 'categoryLabel' => 'Industry Compliance · Quality', 'categories' => ['industry-compliance'], 'services' => ['Gap assessment', 'Quality system implementation', 'Certification support'], 'href' => route('site.page', ['slug' => 'frameworks/iso-9001'])],
            ['id' => 'iso-14001', 'title' => 'ISO 14001', 'short' => 'ISO 14001', 'purpose' => 'Manage environmental obligations, operational impacts, controls and improvement objectives through a structured system.', 'categoryLabel' => 'Industry Compliance · Environment', 'categories' => ['industry-compliance'], 'services' => ['Aspect review', 'System implementation', 'Internal audit'], 'href' => route('site.page', ['slug' => 'frameworks/iso-14001'])],
            ['id' => 'iso-45001', 'title' => 'ISO 45001', 'short' => 'ISO 45001', 'purpose' => 'Strengthen health and safety governance through risk controls, consultation, incident learning and assurance.', 'categoryLabel' => 'Industry Compliance · Health & Safety', 'categories' => ['industry-compliance'], 'services' => ['Safety system review', 'Risk controls', 'Audit readiness'], 'href' => route('site.page', ['slug' => 'frameworks/iso-45001'])],
            ['id' => 'ndis', 'title' => 'NDIS Practice Standards', 'short' => 'NDIS Standards', 'purpose' => 'Align provider governance, safeguards, policies and practice evidence with registration and audit expectations.', 'categoryLabel' => 'Industry Compliance · Care', 'categories' => ['industry-compliance'], 'services' => ['Evidence mapping', 'Policy review', 'Readiness support'], 'href' => route('site.page', ['slug' => 'frameworks/ndis-practice-standards'])],
            ['id' => 'aged-care', 'title' => 'Aged Care Quality Standards', 'short' => 'Aged Care Standards', 'purpose' => 'Organise governance, policy evidence, improvement actions and review routines for quality compliance.', 'categoryLabel' => 'Industry Compliance · Care', 'categories' => ['industry-compliance'], 'services' => ['Current-state review', 'Policy refresh', 'Evidence organisation'], 'href' => route('site.page', ['slug' => 'frameworks/aged-care-quality-standards'])],
        ];
    @endphp

    <section class="home-section frameworks-section" id="compliance-ecosystem">
        <div class="container">
            <div class="home-section__heading">
                <div>
                    <p class="home-kicker">Frameworks supported</p>
                    <h2>One operating system. Multiple obligations.</h2>
                </div>
                <p>Explore how the standards we support connect to a coherent set of controls, owners and evidence.</p>
            </div>
            <x-compliance-constellation :standards="$constellationStandards" :categories="$constellationCategories" />
        </div>
    </section>

    @php
        $consultingStages = [
            ['id' => 'discover', 'title' => 'Discover', 'description' => 'Confirm context, obligations, deadlines and priorities.', 'outcome' => 'An agreed scope, decision context and practical starting point.'],
            ['id' => 'assess', 'title' => 'Assess', 'description' => 'Identify gaps, risk and the evidence already available.', 'outcome' => 'A prioritised view of risk, control gaps and usable evidence.'],
            ['id' => 'implement', 'title' => 'Implement', 'description' => 'Build controls, documents and operating routines with your team.', 'outcome' => 'Owned controls and repeatable routines that work in practice.'],
            ['id' => 'assure', 'title' => 'Assure', 'description' => 'Test effectiveness, close actions and prepare people for review.', 'outcome' => 'Clear assurance evidence and fewer surprises during external review.'],
        ];
    @endphp

    <section class="home-section home-section--navy" id="consulting-process">
        <div class="container">
            <div class="home-section__heading home-section__heading--light">
                <div><p class="home-kicker">Our consulting process</p><h2>A simple route from uncertainty to assurance.</h2></div>
                <p>Every engagement has a defined starting point, visible outputs and a practical handover.</p>
            </div>
            <x-consulting-journey
                :stages="$consultingStages"
                :cta-href="route('site.page', 'contact-us')"
            />
        </div>
    </section>

    <section class="home-section results-section">
        <div class="container results-grid">
            <div class="results-story">
                <p class="home-kicker">Typical engagement result</p>
                <h2>From scattered evidence to an audit-ready program.</h2>
                <p>A growing organisation needed clearer ownership and reliable evidence before external review. We structured its risk register, connected policies to controls and introduced a practical review rhythm.</p>
                <blockquote>“Our team could finally see what mattered, who owned it and what evidence proved it.”</blockquote>
                <a class="home-button home-button--outline" href="{{ route('site.page', 'case-studies') }}">Read our case studies</a>
            </div>
            <dl class="result-measures">
                <div><dt>Clear ownership</dt><dd>Control responsibilities mapped to accountable roles.</dd></div>
                <div><dt>Visible evidence</dt><dd>Records, registers and review packs organised for assurance.</dd></div>
                <div><dt>Fewer surprises</dt><dd>Findings surfaced early enough to take corrective action.</dd></div>
            </dl>
        </div>
    </section>

    <section class="home-final-cta">
        <div class="container home-final-cta__inner">
            <div><p class="home-kicker">Start with a clear conversation</p><h2>Turn your current state into a practical compliance plan.</h2><p>Tell us the framework, deadline and where the system feels unclear. We will help identify the right starting point.</p></div>
            <a class="home-button home-button--light" href="{{ route('site.page', 'contact-us') }}">Talk to a consultant</a>
        </div>
    </section>
@endsection
