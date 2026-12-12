@extends('layouts.admin')

@section('title', $engagement->focusLabel())

@section('content')
    <div class="portal-page delivery-workspace">
        <div class="portal-page-heading delivery-heading">
            <div>
                <div class="client-profile-heading__meta"><span class="status-pill status-pill--{{ $engagement->status }}">{{ $engagement->statusLabel() }}</span><span>{{ $engagement->stageLabel() }}</span><span>{{ $engagement->reference }}</span></div>
                <h1>{{ $engagement->focusLabel() }}</h1>
                <p><a href="{{ route('admin.clients.show', $client) }}">{{ $client->company }}</a> · {{ collect([$engagement->framework, $engagement->service])->filter()->implode(' · ') }}</p>
            </div>
            <div class="portal-heading-actions">
                <a class="portal-secondary-button" href="{{ route('admin.clients.show', $client) }}">Client profile</a>
                @if($engagement->isLocked())
                    <form method="POST" action="{{ route('admin.engagements.reopen', $engagement) }}" onsubmit="return confirm('Reopen this completed engagement for editing?')">@csrf<button class="portal-secondary-button" type="submit">Reopen engagement</button></form>
                @else
                    <a class="portal-primary-button" href="{{ route('admin.engagements.edit', $engagement) }}">Edit service</a>
                    <form method="POST" action="{{ route('admin.engagements.close', $engagement) }}" onsubmit="return confirm('Mark this engagement complete and lock delivery editing?')">@csrf<button class="portal-secondary-button" type="submit">Complete &amp; lock</button></form>
                @endif
            </div>
        </div>

        @if($engagement->isLocked())
            <div class="delivery-locked-notice"><strong>Completed service — read-only</strong><span>This workspace is preserved as delivered. Reopen it deliberately if further changes are required.</span></div>
        @endif

        <section class="portal-metrics" aria-label="Delivery overview">
            <article class="portal-metric"><span>Current stage</span><strong>{{ $engagement->stageLabel() }}</strong><small>{{ $engagement->statusLabel() }}</small></article>
            <article class="portal-metric"><span>Progress</span><strong>{{ $engagement->progress_percentage }}%</strong><small>Calculated from delivery records</small></article>
            <article class="portal-metric"><span>Milestones</span><strong>{{ $engagement->milestones->where('status', 'completed')->count() }}/{{ $engagement->milestones->count() }}</strong><small>Completed delivery steps</small></article>
            <article class="portal-metric"><span>Deliverables</span><strong>{{ $engagement->deliverables->where('status', 'complete')->count() }}/{{ $engagement->deliverables->count() }}</strong><small>Complete policies and records</small></article>
        </section>

        <div class="delivery-summary-grid">
            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Delivery brief</h2><p>Ownership, timing and agreed scope.</p></div></div>
                <div class="portal-info-grid">
                    <div><span>Consultant owner</span><p>{{ $engagement->consultant_owner ?: $client->owner ?: 'Unassigned' }}</p></div>
                    <div><span>Target completion</span><p>{{ $engagement->target_date?->format('d M Y') ?: 'Not set' }}</p></div>
                    <div><span>Commercial reference</span><p>{{ $engagement->commercial_reference ?: 'Not recorded' }}</p></div>
                    <div><span>Started</span><p>{{ $engagement->started_at?->format('d M Y') ?: 'Not set' }}</p></div>
                </div>
                <div class="portal-message-box"><h3>Scope</h3><p>{{ $engagement->scope ?: 'No scope summary recorded.' }}</p></div>
            </section>
            <section class="portal-panel delivery-client-update">
                <div class="portal-panel__heading"><div><h2>Client-facing update</h2><p>The plain-language status displayed in the client portal.</p></div></div>
                <div><span>Progress summary</span><p>{{ $engagement->client_summary ?: 'No client-facing progress summary has been added.' }}</p></div>
                <div><span>Next action</span><p>{{ $engagement->client_next_action ?: 'No client-facing next action has been added.' }}</p><small>{{ $engagement->next_action_at?->format('Due d M Y') }}</small></div>
                <div class="delivery-internal-note"><span>Internal update</span><p>{{ $engagement->notes ?: 'No internal update recorded.' }}</p></div>
            </section>
        </div>

        <div class="delivery-columns">
            <section class="portal-panel" id="milestones">
                <div class="portal-panel__heading"><div><h2>Delivery milestones</h2><p>Ordered stages, deadlines and blockers.</p></div></div>
                <div class="delivery-record-list">
                    @forelse($engagement->milestones as $milestone)
                        <article class="delivery-record">
                            <div class="delivery-record__top"><div><span>{{ str_pad($milestone->sort_order, 2, '0', STR_PAD_LEFT) }}</span><div><strong>{{ $milestone->title }}</strong><small>{{ $milestone->description ?: 'No description' }}</small></div></div><span class="status-pill status-pill--{{ $milestone->status }}">{{ $milestone->statusLabel() }}</span></div>
                            <div class="delivery-record__meta"><span>{{ $milestone->due_at?->format('Due d M Y') ?: 'No due date' }}</span><span>{{ $milestone->client_visible ? 'Client visible' : 'Internal only' }}</span></div>
                            @unless($engagement->isLocked())
                                <div class="delivery-record__actions"><details><summary>Edit milestone</summary><form method="POST" action="{{ route('admin.engagements.milestones.update', [$engagement, $milestone]) }}">@csrf @method('PATCH') @include('admin.engagements.milestone-fields', ['milestone' => $milestone])<button class="portal-primary-button" type="submit">Save milestone</button></form></details><form method="POST" action="{{ route('admin.engagements.milestones.destroy', [$engagement, $milestone]) }}" onsubmit="return confirm('Remove this milestone?')">@csrf @method('DELETE')<button class="portal-link-danger" type="submit">Remove</button></form></div>
                            @endunless
                        </article>
                    @empty
                        <p class="portal-empty">No delivery milestones have been added.</p>
                    @endforelse
                </div>
                @unless($engagement->isLocked())
                    <details class="delivery-add-record" @if($engagement->milestones->isEmpty()) open @endif><summary>Add milestone</summary><form method="POST" action="{{ route('admin.engagements.milestones.store', $engagement) }}">@csrf @include('admin.engagements.milestone-fields', ['milestone' => new \App\Models\EngagementMilestone])<button class="portal-primary-button" type="submit">Add milestone</button></form></details>
                @endunless
            </section>

            <section class="portal-panel" id="deliverables">
                <div class="portal-panel__heading"><div><h2>Deliverables &amp; evidence</h2><p>Policies, procedures, registers, records and reports.</p></div></div>
                <div class="delivery-record-list">
                    @forelse($engagement->deliverables as $deliverable)
                        <article class="delivery-record">
                            <div class="delivery-record__top"><div><span>{{ strtoupper(substr($deliverable->category, 0, 2)) }}</span><div><strong>{{ $deliverable->title }}</strong><small>{{ $deliverable->categoryLabel() }} · {{ $deliverable->description ?: 'No description' }}</small></div></div><span class="status-pill status-pill--{{ $deliverable->status }}">{{ $deliverable->statusLabel() }}</span></div>
                            <div class="delivery-record__meta"><span>{{ $deliverable->due_at?->format('Due d M Y') ?: 'No due date' }}</span><span>{{ $deliverable->client_visible ? 'Client visible' : 'Internal only' }}</span><span>Owner: {{ $deliverable->owner ?: $engagement->consultant_owner ?: 'Unassigned' }}</span></div>
                            <div class="document-library">
                                @if($deliverable->versions->isNotEmpty())
                                    @php($currentVersion = $deliverable->versions->firstWhere('is_current', true))
                                    <div class="document-current">
                                        <div><span class="document-file-mark">{{ strtoupper($currentVersion?->extension ?? $deliverable->versions->first()->extension) }}</span><div><strong>{{ $currentVersion?->original_name ?: 'No cleared current version' }}</strong><small>{{ $currentVersion ? 'Version '.$currentVersion->version_number.' · '.$currentVersion->formattedSize().' · '.$currentVersion->scanLabel() : 'Latest upload is quarantined or awaiting clearance' }}</small></div></div>
                                        @if($currentVersion)<div class="document-actions">@if($currentVersion->isPreviewable())<a class="portal-secondary-button" href="{{ route('admin.documents.preview', $currentVersion) }}" target="_blank">Preview</a>@endif<a class="portal-secondary-button" href="{{ route('admin.documents.download', $currentVersion) }}">Download</a></div>@endif
                                    </div>
                                    <details class="document-version-history"><summary>Version history ({{ $deliverable->versions->count() }})</summary><div>
                                        @foreach($deliverable->versions as $version)
                                            <article><div><strong>v{{ $version->version_number }} · {{ $version->original_name }}</strong><span @class(['document-scan', 'document-scan--passed' => $version->isAccessible(), 'document-scan--blocked' => ! $version->isAccessible()])>{{ $version->scanLabel() }}</span></div><small>{{ $version->formattedSize() }} · {{ $version->created_at->format('d M Y, H:i') }} · {{ $version->uploadedByAdmin?->name ?: 'System' }} · SHA-256 {{ substr($version->sha256, 0, 12) }}…</small>@if($version->release_notes)<p>{{ $version->release_notes }}</p>@endif<div class="document-actions">@if($version->isPreviewable())<a href="{{ route('admin.documents.preview', $version) }}" target="_blank">Preview</a>@endif @if($version->isAccessible())<a href="{{ route('admin.documents.download', $version) }}">Download</a>@endif @if(!$version->is_current && $version->isAccessible() && !$engagement->isLocked())<form method="POST" action="{{ route('admin.engagements.deliverables.documents.current', [$engagement, $deliverable, $version]) }}">@csrf<button type="submit">Make current</button></form>@endif</div>
                                                @if($version->accessLogs->isNotEmpty())<details class="document-access-history"><summary>{{ $version->accessLogs->count() }} access events</summary><ul>@foreach($version->accessLogs as $log)<li>{{ ucfirst($log->action) }} · {{ $log->actorName() }} · {{ $log->created_at->format('d M Y, H:i') }}</li>@endforeach</ul></details>@endif
                                            </article>
                                        @endforeach
                                    </div></details>
                                @else
                                    <p class="document-empty">No document has been uploaded for this deliverable.</p>
                                @endif
                                @unless($engagement->isLocked())
                                    <details class="document-upload" @if($deliverable->versions->isEmpty()) open @endif><summary>{{ $deliverable->versions->isEmpty() ? 'Upload first document' : 'Upload a new version' }}</summary><form method="POST" enctype="multipart/form-data" action="{{ route('admin.engagements.deliverables.documents.store', [$engagement, $deliverable]) }}">@csrf<label><span>Document</span><input type="file" name="document" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.png,.jpg,.jpeg" required><small>PDF, Office, CSV, text, PNG or JPEG · maximum {{ number_format(config('documents.max_upload_kb') / 1024) }} MB</small></label><label><span>Version notes</span><textarea name="release_notes" rows="2" placeholder="What changed in this version?"></textarea></label><button class="portal-primary-button" type="submit">Upload securely</button></form></details>
                                @endunless
                            </div>
                            @unless($engagement->isLocked())
                                <div class="delivery-record__actions"><details><summary>Edit deliverable</summary><form method="POST" action="{{ route('admin.engagements.deliverables.update', [$engagement, $deliverable]) }}">@csrf @method('PATCH') @include('admin.engagements.deliverable-fields', ['deliverable' => $deliverable])<button class="portal-primary-button" type="submit">Save deliverable</button></form></details><form method="POST" action="{{ route('admin.engagements.deliverables.destroy', [$engagement, $deliverable]) }}" onsubmit="return confirm('Remove this deliverable?')">@csrf @method('DELETE')<button class="portal-link-danger" type="submit">Remove</button></form></div>
                            @endunless
                        </article>
                    @empty
                        <p class="portal-empty">No deliverables have been added.</p>
                    @endforelse
                </div>
                @unless($engagement->isLocked())
                    <details class="delivery-add-record" @if($engagement->deliverables->isEmpty()) open @endif><summary>Add deliverable</summary><form method="POST" action="{{ route('admin.engagements.deliverables.store', $engagement) }}">@csrf @include('admin.engagements.deliverable-fields', ['deliverable' => new \App\Models\EngagementDeliverable])<button class="portal-primary-button" type="submit">Add deliverable</button></form></details>
                @endunless
            </section>
        </div>

        <section class="portal-panel">
            <div class="portal-panel__heading"><div><h2>Workspace activity</h2><p>Recent engagement, milestone and deliverable changes.</p></div></div>
            <div class="client-activity-timeline">@forelse($engagement->activities as $activity)<article><span class="client-activity-timeline__marker"></span><div><div><strong>{{ $activity->subject }}</strong><span>{{ $activity->typeLabel() }}</span></div><p>{{ $activity->body }}</p><small>{{ $activity->occurred_at->format('d M Y, H:i') }} · {{ $activity->author ?: 'System' }}</small></div></article>@empty<p class="portal-empty">No workspace activity yet.</p>@endforelse</div>
        </section>
    </div>
@endsection
