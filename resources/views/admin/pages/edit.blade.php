@extends('layouts.admin')

@section('title', 'Edit '.$page->title)

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>{{ $page->title }}</h1>
                <p>Update page settings, SEO metadata and section JSON.</p>
            </div>
            <a class="portal-secondary-button" href="{{ $page->publicPath() }}" target="_blank">View page</a>
        </div>

        <form class="portal-panel portal-form" method="POST" action="{{ route('admin.pages.update', $page) }}">
            @csrf
            @method('PATCH')
            <div class="portal-form-grid">
                <label>
                    <span>Page title</span>
                    <input name="title" value="{{ old('title', $page->title) }}" required>
                </label>
                <label>
                    <span>URL slug</span>
                    <input name="slug" value="{{ old('slug', $page->slug) }}" required>
                </label>
                <label>
                    <span>Publishing status</span>
                    <select name="status">
                        @foreach (['draft', 'published', 'archived'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $page->status) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Template</span>
                    <select name="template">
                        @foreach (['landing', 'standard', 'article'] as $template)
                            <option value="{{ $template }}" @selected(old('template', $page->template) === $template)>{{ ucfirst($template) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="is-wide">
                    <span>SEO JSON</span>
                    <textarea name="seo_json" rows="7" class="code-textarea" required>{{ old('seo_json', $seoJson) }}</textarea>
                </label>
                <label class="is-wide">
                    <span>Sections JSON</span>
                    <textarea name="sections_json" rows="22" class="code-textarea" required>{{ old('sections_json', $sectionsJson) }}</textarea>
                </label>
            </div>
            <div class="portal-form-actions">
                <a class="portal-secondary-button" href="{{ route('admin.pages.index') }}">Back</a>
                <button class="portal-primary-button" type="submit">Save page</button>
            </div>
        </form>
    </div>
@endsection
