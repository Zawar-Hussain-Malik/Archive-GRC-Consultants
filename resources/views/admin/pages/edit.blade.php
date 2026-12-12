@extends('layouts.admin')

@section('title', 'Edit '.$page->title)

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>{{ $page->title }}</h1>
                <p>Update headings, text, lists, calls to action and search metadata.</p>
            </div>
            <a class="portal-secondary-button" href="{{ $page->publicPath() }}" target="_blank">View page</a>
        </div>

        <form class="portal-form" method="POST" action="{{ route('admin.pages.update', $page) }}">
            @method('PATCH')
            @include('admin.pages.form')
            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.pages.index') }}">Back</a>
                <button class="portal-primary-button" type="submit">Save page</button>
            </div>
        </form>
    </div>
@endsection
