@csrf
@php
    $sectionRows = old('sections', $sections);
    $metaTitle = old('seo_meta_title', data_get($page->seo, 'metaTitle', $page->title));
    $metaDescription = old('seo_meta_description', data_get($page->seo, 'metaDescription', ''));
@endphp

<section class="portal-panel">
    <div class="portal-panel__heading">
        <div>
            <h2>Page settings</h2>
            <p>Core publishing and search metadata.</p>
        </div>
    </div>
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
                    <option value="{{ $status }}" @selected(old('status', $page->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Template</span>
            <select name="template">
                @foreach (['landing', 'standard', 'article', 'case-study'] as $template)
                    <option value="{{ $template }}" @selected(old('template', $page->template ?? 'standard') === $template)>{{ str($template)->replace('-', ' ')->title() }}</option>
                @endforeach
            </select>
        </label>
        <label class="is-wide">
            <span>SEO title</span>
            <input name="seo_meta_title" value="{{ $metaTitle }}">
        </label>
        <label class="is-wide">
            <span>SEO description</span>
            <textarea name="seo_meta_description" rows="3">{{ $metaDescription }}</textarea>
        </label>
    </div>
</section>

<section class="portal-panel">
    <div class="portal-panel__heading">
        <div>
            <h2>Page sections</h2>
            <p>Edit page layout and content without JSON.</p>
        </div>
    </div>

    <div class="page-editor-stack">
        @foreach ($sectionRows as $index => $section)
            @include('admin.pages.section-editor', [
                'section' => $section,
                'index' => $index,
                'sectionTypes' => $sectionTypes,
                'backgrounds' => $backgrounds,
                'buttonStyles' => $buttonStyles,
            ])
        @endforeach
    </div>
</section>
