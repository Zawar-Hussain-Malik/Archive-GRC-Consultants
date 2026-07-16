@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $client->reference }}</p>
                <h1>Dashboard</h1>
                <p>{{ $client->company }} engagement progress.</p>
            </div>
        </div>

        <section class="portal-metrics">
            <article class="portal-metric">
                <span>Active engagements</span>
                <strong>{{ $activeEngagements->count() }}</strong>
                <small>Not started, in progress, or on hold</small>
            </article>
            <article class="portal-metric">
                <span>Average progress</span>
                <strong>{{ $averageProgress }}%</strong>
                <small>Across all recorded engagements</small>
            </article>
            <article class="portal-metric">
                <span>Completed</span>
                <strong>{{ $completedCount }}</strong>
                <small>Finished service records</small>
            </article>
        </section>

        <section class="portal-panel">
            <div class="portal-panel__heading">
                <div>
                    <h2>Active engagement progress</h2>
                    <p>Current work linked to your organisation.</p>
                </div>
                <a href="{{ route('portal.history') }}">View history</a>
            </div>

            <div class="portal-list">
                @forelse ($activeEngagements as $engagement)
                    <article class="portal-list-card">
                        <div>
                            <strong>{{ $engagement->focusLabel() }}</strong>
                            <span>{{ $engagement->statusLabel() }}</span>
                        </div>
                        <div class="portal-progress">
                            <span>{{ $engagement->progress_percentage }}%</span>
                            <i><b style="width: {{ $engagement->progress_percentage }}%"></b></i>
                        </div>
                    </article>
                @empty
                    <p class="portal-empty">No active engagements are currently recorded.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
