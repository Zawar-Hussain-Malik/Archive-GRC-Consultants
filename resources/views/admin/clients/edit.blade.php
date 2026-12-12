@extends('layouts.admin')

@section('title', 'Edit '.$client->company)

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $client->reference }}</p>
                <h1>Edit {{ $client->company }}</h1>
                <p>Update account details, standards and review dates.</p>
            </div>
        </div>

        <form class="portal-panel portal-form client-record-form" method="POST" action="{{ route('admin.clients.update', $client) }}">
            @method('PATCH')
            @include('admin.clients.form')
            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.clients.show', $client) }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Save client</button>
            </div>
        </form>
    </div>
@endsection
