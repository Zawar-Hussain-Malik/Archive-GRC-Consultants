@extends('layouts.admin')

@section('title', 'Website pages')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>Pages &amp; sections</h1>
                <p>Manage every public page from one organised content library.</p>
            </div>
            <a class="portal-primary-button" href="{{ route('admin.pages.create') }}">New page</a>
        </div>

        <section class="portal-metrics portal-metrics--compact" aria-label="Website content overview">
            <article class="portal-metric"><span>Total pages</span><strong>{{ $pageCounts['total'] }}</strong><small>Across the public website</small></article>
            <article class="portal-metric"><span>Published</span><strong>{{ $pageCounts['published'] }}</strong><small>Visible to visitors</small></article>
            <article class="portal-metric"><span>Drafts</span><strong>{{ $pageCounts['draft'] }}</strong><small>Not publicly visible</small></article>
            <article class="portal-metric"><span>Global content</span><strong>1</strong><small><a href="{{ route('admin.site-settings.edit') }}">Header, footer &amp; brand</a></small></article>
        </section>

        <div class="content-library">
            @foreach ($pageGroups as $group => $pages)
                <section class="portal-panel content-library__group">
                    <div class="portal-panel__heading">
                        <div><h2>{{ $group }}</h2><p>{{ $pages->count() }} {{ Str::plural('page', $pages->count()) }}</p></div>
                    </div>
                    <div class="portal-table-wrap">
                        <table class="portal-table">
                            <thead><tr><th>Page</th><th>Public URL</th><th>Status</th><th>Sections</th><th>Updated</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($pages as $page)
                                    <tr>
                                        <td><a href="{{ route('admin.pages.edit', $page) }}"><strong>{{ $page->title }}</strong></a><small>{{ str($page->template)->replace('-', ' ')->title() }}</small></td>
                                        <td><a href="{{ $page->publicPath() }}" target="_blank">/{{ $page->slug === 'home' ? '' : $page->slug }}</a></td>
                                        <td><span class="status-pill status-pill--{{ $page->status }}">{{ ucfirst($page->status) }}</span></td>
                                        <td>{{ count($page->sections ?? []) }}</td>
                                        <td>{{ $page->updated_at->diffForHumans() }}</td>
                                        <td class="portal-table__actions">
                                            <a class="portal-secondary-button" href="{{ route('admin.pages.edit', $page) }}">Edit</a>
                                            <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('Delete this page?')">
                                                @csrf @method('DELETE')
                                                <button class="portal-danger-button" type="submit">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
@endsection
