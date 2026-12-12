@extends('layouts.admin')

@section('title', 'New framework')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>New framework</h1>
                <p>Create a new compliance framework or standard.</p>
            </div>
            <a class="portal-secondary-button" href="{{ route('admin.frameworks.index') }}">Back to frameworks</a>
        </div>

        <form class="portal-form" method="POST" action="{{ route('admin.frameworks.store') }}">
            @include('admin.frameworks.form')
            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.frameworks.index') }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Save framework</button>
            </div>
        </form>
    </div>
@endsection
