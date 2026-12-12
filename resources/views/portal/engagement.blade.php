@extends('layouts.portal')

@section('title', $engagement->focusLabel())

@section('content')
    <div class="portal-page client-delivery-view">
        <div class="portal-page-heading delivery-heading">
            <div>
                <div class="client-profile-heading__meta"><span class="status-pill status-pill--{{ $engagement->status }}">{{ $engagement->statusLabel() }}</span><span>{{ $engagement->stageLabel() }}</span><span>{{ $engagement->reference }}</span></div>
                <h1>{{ $engagement->focusLabel() }}</h1>
                <p>{{ collect([$engagement->framework, $engagement->service])->filter()->implode(' · ') }} · {{ $client->company }}</p>
            </div>
            <div class="portal-heading-actions"><a class="portal-secondary-button" href="{{ route('portal.dashboard') }}">Back to dashboard</a>@if(auth('client')->user()->role !== 'viewer')<a class="portal-primary-button" href="{{ route('portal.conversations.create', ['engagement' => $engagement->id]) }}">Ask about this service</a>@endif</div>
        </div>

        @if($engagement->isLocked())
            <div class="delivery-complete-banner"><strong>Service completed</strong><span>This delivery record remains available for your reference.</span><small>{{ $engagement->completed_at?->format('Completed d M Y') }}</small></div>
        @endif

        <section class="portal-metrics">
            <article class="portal-metric"><span>Progress</span><strong>{{ $engagement->progress_percentage }}%</strong><small>{{ $engagement->statusLabel() }}</small></article>
            <article class="portal-metric"><span>Current stage</span><strong>{{ $engagement->stageLabel() }}</strong><small>Delivery pathway</small></article>
            <article class="portal-metric"><span>Target date</span><strong>{{ $engagement->target_date?->format('d M Y') ?: 'To be agreed' }}</strong><small>{{ $engagement->target_date?->diffForHumans() }}</small></article>
            <article class="portal-metric"><span>Consultant</span><strong>{{ $engagement->consultant_owner ?: 'Achieve GRC team' }}</strong><small>Service owner</small></article>
        </section>

        <section class="portal-panel client-delivery-summary">
            <div class="portal-panel__heading"><div><h2>Your delivery update</h2><p>A plain-language view of current progress and what happens next.</p></div></div>
            <div class="client-delivery-summary__grid">
                <article><span>Progress summary</span><p>{{ $engagement->client_summary ?: 'Your consultant has not added a progress summary yet.' }}</p></article>
                <article><span>Next action</span><p>{{ $engagement->client_next_action ?: 'No client action is currently recorded.' }}</p><small>{{ $engagement->next_action_at?->format('Due d M Y') }}</small></article>
            </div>
            <div class="client-engagement-progress"><div><span>Overall delivery progress</span><strong>{{ $engagement->progress_percentage }}%</strong></div><i><b style="width: {{ $engagement->progress_percentage }}%"></b></i></div>
        </section>

        <div class="delivery-columns">
            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Milestones</h2><p>The delivery steps visible to your team.</p></div></div>
                <div class="client-delivery-list">
                    @forelse($engagement->milestones as $milestone)
                        <article><span class="client-delivery-list__marker client-delivery-list__marker--{{ $milestone->status }}"></span><div><div><strong>{{ $milestone->title }}</strong><span class="status-pill status-pill--{{ $milestone->status }}">{{ $milestone->statusLabel() }}</span></div><p>{{ $milestone->description }}</p><small>{{ $milestone->due_at?->format('Due d M Y') ?: 'No due date' }}</small></div></article>
                    @empty
                        <p class="portal-empty">No client-visible milestones have been added.</p>
                    @endforelse
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Deliverables</h2><p>Policies, procedures, records and evidence in this service.</p></div></div>
                <div class="client-delivery-list client-delivery-list--deliverables">
                    @forelse($engagement->deliverables as $deliverable)
                        <article><span class="delivery-category-mark">{{ strtoupper(substr($deliverable->category, 0, 2)) }}</span><div><div><strong>{{ $deliverable->title }}</strong><span class="status-pill status-pill--{{ $deliverable->status }}">{{ $deliverable->statusLabel() }}</span></div><p>{{ $deliverable->categoryLabel() }}@if($deliverable->description) · {{ $deliverable->description }}@endif</p><small>{{ $deliverable->due_at?->format('Due d M Y') ?: 'No due date' }} · Owner: {{ $deliverable->owner ?: 'Achieve GRC team' }}</small>
                            @if($deliverable->versions->isNotEmpty())
                                @php($currentVersion = $deliverable->versions->firstWhere('is_current', true))
                                @if($currentVersion)<div class="client-document"><div><span class="document-file-mark">{{ strtoupper($currentVersion->extension) }}</span><div><strong>{{ $currentVersion->original_name }}</strong><small>Version {{ $currentVersion->version_number }} · {{ $currentVersion->formattedSize() }} · uploaded {{ $currentVersion->created_at->format('d M Y') }}</small></div></div><div class="document-actions">@if($currentVersion->isPreviewable())<a class="portal-secondary-button" href="{{ route('portal.documents.preview', $currentVersion) }}" target="_blank">View online</a>@endif<a class="portal-primary-button" href="{{ route('portal.documents.download', $currentVersion) }}">Download</a></div></div>@endif
                                @if($deliverable->versions->count() > 1)<details class="client-document-history"><summary>Previous versions</summary>@foreach($deliverable->versions->where('is_current', false) as $version)<div><span>v{{ $version->version_number }} · {{ $version->original_name }}</span><span class="document-actions">@if($version->isPreviewable())<a href="{{ route('portal.documents.preview', $version) }}" target="_blank">View</a>@endif<a href="{{ route('portal.documents.download', $version) }}">Download</a></span></div>@endforeach</details>@endif
                            @else
                                <p class="document-empty">No downloadable file is available yet.</p>
                            @endif
                        </div></article>
                    @empty
                        <p class="portal-empty">No client-visible deliverables have been added.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
