@extends('layouts.admin')

@section('title', 'Edit '.$framework->title)

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>{{ $framework->title }}</h1>
                <p>Update framework details, description, and outputs.</p>
            </div>
        </div>

        <form id="edit-form" class="portal-form" method="POST" action="{{ route('admin.frameworks.update', $framework) }}">
            @method('PATCH')
            @include('admin.frameworks.form')
            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.frameworks.index') }}">Back</a>
                <button class="portal-primary-button" type="submit" form="edit-form">Save framework</button>
                <button class="portal-danger-button" type="submit" form="delete-form" onclick="return confirm('Delete this framework?')">Delete</button>
            </div>
        </form>

        <form id="delete-form" method="POST" action="{{ route('admin.frameworks.destroy', $framework) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
@endsection
