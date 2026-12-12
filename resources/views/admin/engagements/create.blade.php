@extends('layouts.admin')

@section('title', 'New engagement')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $client->reference }}</p>
                <h1>Add engagement</h1>
                <p>Create a progress and service-history record for {{ $client->company }}.</p>
            </div>
        </div>

        <form class="portal-panel portal-form client-record-form" method="POST" action="{{ route('admin.clients.engagements.store', $client) }}">
            @include('admin.engagements.form')
            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.clients.show', $client) }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Create engagement</button>
            </div>
        </form>
    </div>
@endsection
