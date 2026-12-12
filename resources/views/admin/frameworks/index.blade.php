@extends('layouts.admin')

@section('title', 'Frameworks')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>Frameworks</h1>
                <p>One framework record feeds the homepage, navigation, framework pages and service relationships.</p>
            </div>
            <a class="portal-primary-button" href="{{ route('admin.frameworks.create') }}">Add framework</a>
        </div>

        <section class="portal-metrics portal-metrics--compact" aria-label="Frameworks overview">
            <article class="portal-metric"><span>Total frameworks</span><strong>{{ $counts['total'] }}</strong><small>Across the platform</small></article>
            <article class="portal-metric"><span>Published</span><strong>{{ $counts['published'] }}</strong><small>Visible to visitors</small></article>
        </section>

        <div class="content-library">
            <section class="portal-panel content-library__group">
                <div class="portal-panel__heading">
                    <div><h2>All frameworks</h2><p>{{ $counts['total'] }} {{ Str::plural('framework', $counts['total']) }}</p></div>
                </div>
                <div class="portal-table-wrap">
                    <table class="portal-table">
                        <thead><tr><th>Title</th><th>Slug</th><th>Meta</th><th>Order</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($frameworks as $framework)
                                <tr>
                                    <td><a href="{{ route('admin.frameworks.edit', $framework) }}"><strong>{{ $framework->title }}</strong></a></td>
                                    <td>/{{ $framework->slug }}</td>
                                    <td>{{ $framework->meta }}</td>
                                    <td>{{ $framework->order }}</td>
                                    <td>
                                        @if ($framework->is_published)
                                            <span class="status-pill status-pill--published">Published</span>
                                        @else
                                            <span class="status-pill status-pill--draft">Draft</span>
                                        @endif
                                    </td>
                                    <td class="portal-table__actions">
                                        <a class="portal-secondary-button" href="{{ route('admin.frameworks.edit', $framework) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.frameworks.destroy', $framework) }}" onsubmit="return confirm('Delete this framework?')">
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
        </div>
    </div>
@endsection
