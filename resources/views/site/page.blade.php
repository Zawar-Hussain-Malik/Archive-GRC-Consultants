@extends('layouts.site')

@section('title', ($page->seo['metaTitle'] ?? $page->title).' | '.config('app.name'))
@section('meta_description', $page->seo['metaDescription'] ?? '')

@section('content')
    @foreach ($page->sections ?? [] as $section)
        @continue(!($section['isVisible'] ?? true))
        @include('site.section', ['section' => $section, 'page' => $page])
    @endforeach
@endsection
