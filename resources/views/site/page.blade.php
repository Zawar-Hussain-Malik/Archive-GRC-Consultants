@extends('layouts.site')

@section('body_class', 'corporate-site corporate-page page-'.$page->template.' page-'.str($page->slug)->replace('/', '-'))
@section('title', ($page->seo['metaTitle'] ?? $page->title).' | '.config('app.name'))
@section('meta_description', $page->seo['metaDescription'] ?? '')

@section('content')
    @php
        $visibleSections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true)->values();
        $premiumTypes = ['maturityModel', 'industryTransformation', 'certificationPathway'];
        $regularSections = $visibleSections->reject(fn ($section) => in_array($section['type'] ?? '', $premiumTypes, true))->values();
        $hasHero = $regularSections->contains(fn ($section) => ($section['type'] ?? '') === 'hero');
        $splitLines = fn ($value) => is_array($value) ? $value : preg_split('/\r\n|\r|\n/', (string) $value, -1, PREG_SPLIT_NO_EMPTY);
        $maturitySection = $visibleSections->firstWhere('type', 'maturityModel') ?? [];
        $industrySection = $visibleSections->firstWhere('type', 'industryTransformation') ?? [];
        $certificationSection = $visibleSections->firstWhere('type', 'certificationPathway') ?? [];
        $maturityLevels = $maturitySection['items'] ?? [];
        $caseStudyIndustries = collect($industrySection['items'] ?? [])->map(function ($item) use ($splitLines) {
            $item['summary'] = $item['description'] ?? '';
            $item['before'] = $splitLines($item['before'] ?? '');
            $item['after'] = $splitLines($item['after'] ?? '');
            $item['services'] = $splitLines($item['services'] ?? '');
            return $item;
        })->all();
        $certificationStages = $certificationSection['items'] ?? [];
    @endphp

    @unless($hasHero)
        <section class="page-header">
            <div class="container page-header__inner">
                <p class="corp-kicker">{{ data_get($regularSections->first(), 'eyebrow', data_get($siteContent, 'brand.name')) }}</p>
                <h1>{{ $page->title }}</h1>
                @if (!empty($page->seo['metaDescription']))
                    <p>{{ $page->seo['metaDescription'] }}</p>
                @endif
            </div>
        </section>
    @endunless

    @foreach ($regularSections as $section)
        @include('site.section', [
            'section' => $section,
            'page' => $page,
            'suppressTitle' => !$hasHero && $loop->first && (($section['title'] ?? '') === $page->title),
        ])

        @if ($page->slug === 'about-us' && ($section['id'] ?? '') === 'about-values')
            <section class="maturity-section">
                <div class="container">
                    <x-maturity-model :levels="$maturityLevels" :section="$maturitySection" />
                </div>
            </section>
        @endif

        @if ($page->slug === 'case-studies' && ($section['id'] ?? '') === 'case-studies-grid')
            <section class="industry-transformation-section">
                <div class="container">
                    <x-industry-transformation :industries="$caseStudyIndustries" :section="$industrySection" />
                </div>
            </section>
        @endif

        @if ($page->slug === 'services/certification-audit-support' && ($section['id'] ?? '') === 'certification-audit-support-overview')
            <section class="certification-pathway-section">
                <div class="container">
                    <x-certification-pathway :stages="$certificationStages" :section="$certificationSection" />
                </div>
            </section>
        @endif
    @endforeach

    @isset($framework)
        <section class="corp-section corp-section--soft">
            <div class="container">
                <div class="corp-heading">
                    <div><p class="corp-kicker">Available support</p><h2>Services for {{ $framework->title }}</h2></div>
                    <p>This list comes from the central framework and service catalogue.</p>
                </div>
                <div class="framework-tabs">
                    @foreach ($framework->services as $relatedService)
                        <a class="framework-tab" href="{{ $relatedService->publicPath() }}">{{ $relatedService->title }}</a>
                    @endforeach
                </div>
            </div>
        </section>
    @endisset

    @isset($service)
        <section class="corp-section corp-section--soft">
            <div class="container">
                <div class="corp-heading">
                    <div><p class="corp-kicker">Applicable frameworks</p><h2>Frameworks supported by {{ $service->title }}</h2></div>
                    <p>This list comes from the central framework and service catalogue.</p>
                </div>
                <div class="framework-tabs">
                    @foreach ($service->frameworks as $relatedFramework)
                        <a class="framework-tab" href="{{ $relatedFramework->publicPath() }}">{{ $relatedFramework->title }}</a>
                    @endforeach
                </div>
            </div>
        </section>
    @endisset
@endsection
