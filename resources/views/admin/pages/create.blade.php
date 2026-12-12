@extends('layouts.admin')

@section('title', 'New page')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>New page</h1>
                <p>Create a public page with editable SEO fields and visual section controls.</p>
            </div>
            <a class="portal-secondary-button" href="{{ route('admin.pages.index') }}">Back to pages</a>
        </div>

        <form class="portal-form" method="POST" action="{{ route('admin.pages.store') }}">
            @include('admin.pages.form')
            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.pages.index') }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Create page</button>
            </div>
        </form>
    </div>
@endsection
