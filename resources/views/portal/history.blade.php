@extends('layouts.portal')

@section('title', 'History')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $client->reference }}</p>
                <h1>Engagement history</h1>
                <p>Past and current service records for {{ $client->company }}.</p>
            </div>
        </div>

        <section class="portal-panel">
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Focus</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Started</th>
                            <th>Completed</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($engagements as $engagement)
                            <tr>
                                <td><strong><a href="{{ route('portal.engagements.show', $engagement) }}">{{ $engagement->focusLabel() }}</a></strong><small>{{ $engagement->stageLabel() }}</small></td>
                                <td><span class="status-pill status-pill--{{ $engagement->status }}">{{ $engagement->statusLabel() }}</span></td>
                                <td>
                                    <div class="portal-progress">
                                        <span>{{ $engagement->progress_percentage }}%</span>
                                        <i><b style="width: {{ $engagement->progress_percentage }}%"></b></i>
                                    </div>
                                </td>
                                <td>{{ optional($engagement->started_at)->format('d M Y') ?: 'Not set' }}</td>
                                <td>{{ optional($engagement->completed_at)->format('d M Y') ?: 'Not set' }}</td>
                                <td>{{ $engagement->notes ?: 'No notes recorded' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No engagements recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $engagements->links() }}
        </section>
    </div>
@endsection
