@extends('layouts.site')

@section('body_class', 'corporate-site corporate-page page-'.$page->template)
@section('title', ($page->seo['metaTitle'] ?? $page->title).' | '.config('app.name'))
@section('meta_description', $page->seo['metaDescription'] ?? '')

@section('content')
    @php
        $visibleSections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true)->values();
        $hasHero = $visibleSections->contains(fn ($section) => ($section['type'] ?? '') === 'hero');
        $maturityLevels = [
            ['title' => 'Initial', 'description' => 'Reactive and person-dependent.', 'characteristics' => 'Controls and evidence depend on individual effort, with limited shared structure.', 'risk' => 'Important obligations or actions can be missed when priorities or people change.', 'next' => 'Establish the current state and agree the highest-priority gaps.', 'service' => 'Gap Assessment', 'href' => route('site.page', ['slug' => 'services/gap-assessment'])],
            ['title' => 'Repeatable', 'description' => 'Some routines are documented.', 'characteristics' => 'Core registers and activities exist, but consistency varies between teams or review periods.', 'risk' => 'Evidence quality and control performance remain uneven and difficult to explain.', 'next' => 'Standardise risk, control and action records around clear owners.', 'service' => 'Risk Documentation', 'href' => route('site.page', ['slug' => 'services/risk-documentation'])],
            ['title' => 'Defined', 'description' => 'Roles and controls are established.', 'characteristics' => 'Policies, controls, responsibilities and review routines form a coherent operating system.', 'risk' => 'The design may be sound while practical adoption or evidence still varies.', 'next' => 'Embed controls through training, records, monitoring and management routines.', 'service' => 'Implementation Support', 'href' => route('site.page', ['slug' => 'services/implementation-support'])],
            ['title' => 'Managed', 'description' => 'Performance is measured and reviewed.', 'characteristics' => 'Leaders receive evidence on risk, controls, findings, actions and operating performance.', 'risk' => 'Measures can become reporting exercises unless they support decisions and improvement.', 'next' => 'Use internal audit and review results to test effectiveness and direct action.', 'service' => 'Internal Audit', 'href' => route('site.page', ['slug' => 'services/internal-audit'])],
            ['title' => 'Optimized', 'description' => 'Improvement is continuous.', 'characteristics' => 'Lessons, assurance results and changing obligations routinely improve the system.', 'risk' => 'Maturity can regress if ownership, maintenance and evidence rhythms are not sustained.', 'next' => 'Maintain the cycle and adjust controls as risk, operations and obligations change.', 'service' => 'Ongoing Maintenance', 'href' => route('site.page', ['slug' => 'services/ongoing-maintenance'])],
        ];
        $caseStudyIndustries = [
            ['title' => 'Manufacturing', 'standard' => 'ISO 9001', 'summary' => 'A fabrication team needed a credible quality-system pathway and organised evidence before a tender deadline.', 'before' => ['Evidence spread across folders, emails and spreadsheets', 'Strong process knowledge without a clear proof trail', 'Remaining certification actions were difficult to explain'], 'after' => ['Core processes and document controls mapped', 'A simple action register with accountable owners', 'A clearer evidence pack and certification pathway'], 'services' => ['Gap assessment', 'Implementation support', 'Audit preparation'], 'href' => route('site.page', ['slug' => 'case-studies/fabrication-iso-9001-tender-readiness'])],
            ['title' => 'Transport & Logistics', 'standard' => 'ISO 45001', 'summary' => 'A two-depot operator needed to understand its safety-system gaps and separate urgent evidence work from staged improvement.', 'before' => ['Safety evidence varied between two depots', 'Hazard, training and contractor records needed review', 'Immediate gaps and longer-term improvements were mixed together'], 'after' => ['Current evidence reviewed across both locations', 'Immediate assurance gaps clearly prioritised', 'A staged implementation plan connected to routine operations'], 'services' => ['Gap assessment', 'Risk documentation', 'Implementation planning'], 'href' => route('site.page', ['slug' => 'case-studies/logistics-iso-45001-gap-plan'])],
            ['title' => 'Aged Care', 'standard' => 'Aged Care Quality Standards', 'summary' => 'An established provider needed refreshed policies and a cleaner evidence structure before external quality activity.', 'before' => ['Policies and registers needed scheduled review', 'Evidence was not consistently organised by requirement', 'Open actions and record ownership needed clarification'], 'after' => ['Policy alignment refreshed', 'Evidence organised around review expectations', 'A maintenance rhythm for audits, actions and updates'], 'services' => ['Policy review', 'Evidence organisation', 'Ongoing maintenance'], 'href' => route('site.page', ['slug' => 'case-studies/aged-care-quality-standards-maintenance'])],
        ];
        $certificationStages = [
            ['title' => 'Scope Definition', 'description' => 'Confirm the framework, boundaries, sites, processes, interested parties and target audit timing.', 'deliverable' => 'Agreed scope and engagement plan', 'outcome' => 'Everyone understands what the system and audit will cover.'],
            ['title' => 'Gap Assessment', 'description' => 'Compare current documents, practices and records with the selected framework.', 'deliverable' => 'Prioritised gap and action plan', 'outcome' => 'Urgent readiness issues are separated from staged improvement work.'],
            ['title' => 'Risk Assessment', 'description' => 'Structure material risks, criteria, treatment decisions and control expectations.', 'deliverable' => 'Risk register and treatment priorities', 'outcome' => 'Controls and resources are connected to proportionate risk decisions.'],
            ['title' => 'Policy & Control Implementation', 'description' => 'Build the policies, controls, responsibilities, forms and routines needed to operate the system.', 'deliverable' => 'Working management-system controls', 'outcome' => 'Teams have usable requirements and clear ownership.'],
            ['title' => 'Evidence Collection', 'description' => 'Organise records, reviews, registers, training and operating evidence around the audit scope.', 'deliverable' => 'Structured evidence pack', 'outcome' => 'Process owners can find and explain the proof behind each control.'],
            ['title' => 'Internal Audit', 'description' => 'Test the system, document findings and track corrective actions before external review.', 'deliverable' => 'Audit report and closure evidence', 'outcome' => 'Weaknesses are surfaced while there is still time to respond.'],
            ['title' => 'Management Review', 'description' => 'Review performance, risk, findings, resources, objectives and improvement priorities.', 'deliverable' => 'Management review record and decisions', 'outcome' => 'Leadership oversight and required decisions are visible.'],
            ['title' => 'Certification & Improvement', 'description' => 'Support certification activity, respond to findings and maintain the system after the audit.', 'deliverable' => 'Audit support and maintenance rhythm', 'outcome' => 'Assurance becomes an operating cycle rather than a one-time event.'],
        ];
    @endphp

    @unless($hasHero)
        <section class="page-header">
            <div class="container page-header__inner">
                <p class="corp-kicker">{{ str_starts_with($page->slug, 'services/') ? 'Consulting service' : 'Archive GRC Consultants' }}</p>
                <h1>{{ $page->title }}</h1>
                @if (!empty($page->seo['metaDescription']))
                    <p>{{ $page->seo['metaDescription'] }}</p>
                @endif
            </div>
        </section>
    @endunless

    @foreach ($visibleSections as $section)
        @include('site.section', [
            'section' => $section,
            'page' => $page,
            'suppressTitle' => !$hasHero && $loop->first && (($section['title'] ?? '') === $page->title),
        ])

        @if ($page->slug === 'about-us' && ($section['id'] ?? '') === 'about-values')
            <section class="maturity-section">
                <div class="container">
                    <x-maturity-model :levels="$maturityLevels" />
                </div>
            </section>
        @endif

        @if ($page->slug === 'case-studies' && ($section['id'] ?? '') === 'case-studies-grid')
            <section class="industry-transformation-section">
                <div class="container">
                    <x-industry-transformation :industries="$caseStudyIndustries" />
                </div>
            </section>
        @endif

        @if ($page->slug === 'services/certification-audit-support' && ($section['id'] ?? '') === 'certification-audit-support-overview')
            <section class="certification-pathway-section">
                <div class="container">
                    <x-certification-pathway :stages="$certificationStages" />
                </div>
            </section>
        @endif
    @endforeach
@endsection
