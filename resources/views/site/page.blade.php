@extends('layouts.site')

@section('body_class', 'corporate-site corporate-page page-'.$page->template)
@section('title', ($page->seo['metaTitle'] ?? $page->title).' | '.config('app.name'))
@section('meta_description', $page->seo['metaDescription'] ?? '')

@section('content')
    @php
        $visibleSections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true)->values();
        $hasHero = $visibleSections->contains(fn ($section) => ($section['type'] ?? '') === 'hero');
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
    @endforeach
@endsection
