@extends('layouts.admin')

@section('title', 'Website pages')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>Pages</h1>
                <p>Edit the public website content stored in Laravel.</p>
            </div>
        </div>

        <section class="portal-panel">
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Status</th>
                            <th>Template</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pages as $page)
                            <tr>
                                <td><a href="{{ route('admin.pages.edit', $page) }}"><strong>{{ $page->title }}</strong></a></td>
                                <td><a href="{{ $page->publicPath() }}" target="_blank">/{{ $page->slug === 'home' ? '' : $page->slug }}</a></td>
                                <td><span class="status-pill status-pill--{{ $page->status }}">{{ ucfirst($page->status) }}</span></td>
                                <td>{{ ucfirst($page->template) }}</td>
                                <td>{{ $page->updated_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
