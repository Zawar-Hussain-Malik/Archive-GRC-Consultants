@extends('layouts.admin')

@section('title', 'Edit engagement')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $client->reference }}</p>
                <h1>Edit engagement</h1>
                <p>Update status, progress and notes for {{ $client->company }}.</p>
            </div>
        </div>

        <form class="portal-panel portal-form" method="POST" action="{{ route('admin.engagements.update', $engagement) }}">
            @method('PATCH')
            @include('admin.engagements.form')
            <div class="portal-form-actions">
                <a class="portal-secondary-button" href="{{ route('admin.clients.show', $client) }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Save engagement</button>
            </div>
        </form>
    </div>
@endsection
