@extends('layouts.admin')

@section('title', $client->company)

@section('content')
    @php($portalCredentials = session('portal_credentials'))
    <div class="portal-page client-workspace">
        <div class="portal-page-heading client-profile-heading">
            <div>
                <div class="client-profile-heading__meta"><span class="status-pill status-pill--{{ $client->status }}">{{ $client->statusLabel() }}</span><span>{{ $client->accountTierLabel() }} account</span><span>{{ $client->reference }}</span></div>
                <h1>{{ $client->company }}</h1>
                <p>{{ $client->industry ?: 'Industry not specified' }} · {{ $client->formattedAddress() }}</p>
            </div>
            <div class="portal-heading-actions">
                <a class="portal-secondary-button" href="{{ route('admin.clients.index') }}">All clients</a>
                <a class="portal-secondary-button" href="{{ route('admin.compliance.client', $client) }}">Compliance modules</a>
                <a class="portal-secondary-button" href="{{ route('admin.clients.engagements.create', $client) }}">Add engagement</a>
                <a class="portal-primary-button" href="{{ route('admin.clients.edit', $client) }}">Edit profile</a>
            </div>
        </div>

        <nav class="client-workspace-nav" aria-label="Client profile sections">
            <a href="#overview">Overview</a>@if(auth()->user()->isAdmin())<a href="#portal-access">Portal access</a>@endif<a href="#contacts">Contacts</a><a href="#engagements">Services</a><a href="#conversations">Conversations</a><a href="#requests">Requests</a><a href="#activity">Activity</a>
        </nav>

        @if($portalCredentials)
            <section class="portal-credential-reveal" aria-labelledby="temporary-credentials-heading">
                <div class="portal-credential-reveal__heading">
                    <div><span>One-time credential reveal</span><h2 id="temporary-credentials-heading">Copy these details before leaving this page</h2><p>The temporary password is shown once and is not stored in readable form.</p></div>
                    <span class="client-primary-badge">Secure handoff</span>
                </div>
                <div class="portal-credential-grid">
                    <label><span>Portal URL</span><span class="portal-copy-field"><input id="credential-url" value="{{ $portalCredentials['url'] }}" readonly><button type="button" data-copy-target="credential-url">Copy</button></span></label>
                    <label><span>Username</span><span class="portal-copy-field"><input id="credential-username" value="{{ $portalCredentials['username'] }}" readonly><button type="button" data-copy-target="credential-username">Copy</button></span></label>
                    <label><span>Temporary password</span><span class="portal-copy-field"><input id="credential-password" value="{{ $portalCredentials['password'] }}" readonly><button type="button" data-copy-target="credential-password">Copy</button></span></label>
                </div>
                <button class="portal-secondary-button" type="button" data-copy-invitation data-portal-url="{{ $portalCredentials['url'] }}" data-portal-username="{{ $portalCredentials['username'] }}" data-portal-password="{{ $portalCredentials['password'] }}">Copy complete invitation</button>
            </section>
        @endif

        <section class="portal-metrics" aria-label="Client relationship summary">
            <article class="portal-metric"><span>Open services</span><strong>{{ $profileMetrics['activeServices'] }}</strong><small>Planned, active or on hold</small></article>
            <article class="portal-metric"><span>Overall progress</span><strong>{{ $profileMetrics['overallProgress'] }}%</strong><small>Across all service engagements</small></article>
            <article class="portal-metric"><span>Completed services</span><strong>{{ $profileMetrics['completedServices'] }}</strong><small>Preserved in service history</small></article>
            <article class="portal-metric"><span>Open conversations</span><strong>{{ $profileMetrics['openConversations'] }}</strong><small>Client portal queries</small></article>
        </section>

        <div class="client-profile-grid" id="overview">
            <section class="portal-panel client-overview-card">
                <div class="portal-panel__heading"><div><h2>Relationship overview</h2><p>What matters about this client right now.</p></div><span class="client-tier client-tier--{{ $client->account_tier }}">{{ $client->accountTierLabel() }}</span></div>
                <p class="client-relationship-summary">{{ $client->relationship_summary ?: 'Add a concise relationship summary so anyone opening this profile understands the client’s objectives, context and current priorities.' }}</p>
                <div class="portal-info-grid client-info-grid">
                    <div><span>Legal name</span><p>{{ $client->legal_name ?: $client->company }}</p></div>
                    <div><span>Company size</span><p>{{ \App\Models\Enquiry::COMPANY_SIZE_OPTIONS[$client->company_size] ?? 'Not recorded' }}</p></div>
                    <div><span>Primary contact</span><p>{{ $client->contact_name }}</p><a href="mailto:{{ $client->email }}">{{ $client->email }}</a></div>
                    <div><span>Relationship owner</span><p>{{ $client->owner ?: 'Unassigned' }}</p></div>
                    <div><span>Last contact</span><p>{{ $client->last_contact_at?->format('d M Y') ?: 'Not recorded' }}</p><small>{{ $client->last_contact_at?->diffForHumans() }}</small></div>
                    <div @class(['is-overdue' => $client->next_review_at?->isPast()])><span>Next review</span><p>{{ $client->next_review_at?->format('d M Y') ?: 'Not scheduled' }}</p><small>{{ $client->next_review_at?->diffForHumans() }}</small></div>
                    <div><span>Source</span><p>{{ $client->source ?: 'Not recorded' }}</p></div>
                    <div><span>Website</span>@if($client->website)<a href="{{ str_starts_with($client->website, 'http') ? $client->website : 'https://'.$client->website }}" target="_blank">{{ $client->website }}</a>@else<p>Not recorded</p>@endif</div>
                </div>
                <div class="client-classification">
                    <div><span>Standards</span><div class="portal-chip-list">@forelse ($client->standards ?? [] as $standard)<span>{{ $standard }}</span>@empty<span>None recorded</span>@endforelse</div></div>
                    <div><span>Tags</span><div class="portal-chip-list portal-chip-list--muted">@forelse ($client->tags ?? [] as $tag)<span>{{ $tag }}</span>@empty<span>None recorded</span>@endforelse</div></div>
                </div>
            </section>

            <aside class="portal-panel client-attention-card">
                <div class="portal-panel__heading"><div><h2>Account attention</h2><p>Dates and notes that need visibility.</p></div></div>
                <div class="client-attention-list">
                    <article @class(['is-overdue' => $client->next_review_at?->isPast()])><span>Next relationship review</span><strong>{{ $client->next_review_at?->format('d M Y') ?: 'Not scheduled' }}</strong><small>{{ $client->next_review_at?->diffForHumans() ?: 'Add a review date to keep ownership clear.' }}</small></article>
                    <article><span>Open service actions</span><strong>{{ $client->engagements->whereNotNull('next_action')->whereIn('status', ['not_started', 'in_progress', 'on_hold'])->count() }}</strong><small>Next actions recorded across active services.</small></article>
                    <article><span>Case study</span><strong>{{ $client->case_study_candidate ? 'Candidate' : 'Not marked' }}</strong><small>Internal relationship classification.</small></article>
                </div>
                <div class="portal-message-box"><h3>Internal account notes</h3><p>{{ $client->notes ?: 'No internal account notes yet.' }}</p></div>
            </aside>
        </div>

        @if(auth()->user()->isAdmin())
        <section class="portal-panel portal-access-panel" id="portal-access">
            <div class="portal-panel__heading">
                <div><h2>Client portal access</h2><p>Provision users, manage access, rotate credentials and review the security history.</p></div>
                <a href="{{ $portalUrl }}" target="_blank" rel="noopener">Open portal</a>
            </div>

            <div class="portal-access-summary">
                <div><span>Portal URL</span><strong>{{ $portalUrl }}</strong></div>
                <div><span>Active users</span><strong>{{ $client->clientUsers->where('is_active', true)->count() }}</strong></div>
                <div><span>Last sign-in</span><strong>{{ $client->clientUsers->max('last_login_at')?->format('d M Y, H:i') ?: 'No sign-ins yet' }}</strong></div>
            </div>

            @unless($mailDeliveryConfigured)
                <div class="flash flash--warning">
                    <strong>Email delivery is not configured.</strong>
                    Invitations are currently captured by {{ $mailTransportLabel }} and are not delivered to the client. Create the portal and copy the one-time credentials below, or configure SMTP before selecting “Email the invitation now”.
                </div>
            @endunless

            <div class="portal-access-layout">
                <div class="portal-user-list">
                    @forelse($client->clientUsers as $clientUser)
                        <article class="portal-user-card">
                            <div class="portal-user-card__heading">
                                <span class="portal-avatar">{{ strtoupper(substr($clientUser->name, 0, 1)) }}</span>
                                <div><strong>{{ $clientUser->name }}</strong><a href="mailto:{{ $clientUser->email }}">{{ $clientUser->email }}</a></div>
                                <span @class(['status-pill', 'status-pill--active' => $clientUser->is_active, 'status-pill--archived' => ! $clientUser->is_active])>{{ $clientUser->is_active ? 'Active' : 'Inactive' }}</span>
                            </div>
                            <div class="portal-user-card__facts">
                                <div><span>Role</span><strong>{{ $clientUser->roleLabel() }}</strong></div>
                                <div><span>Last invitation</span><strong>{{ $clientUser->last_invitation_sent_at?->format('d M Y') ?: 'Not sent' }}</strong></div>
                                <div><span>Last sign-in</span><strong>{{ $clientUser->last_login_at?->diffForHumans() ?: 'Never' }}</strong></div>
                                <div><span>Password</span><strong>{{ $clientUser->must_change_password ? 'Temporary' : 'Client changed' }}</strong></div>
                            </div>
                            <div class="portal-user-card__actions">
                                <button class="portal-secondary-button" type="button" data-copy-access data-portal-name="{{ $clientUser->name }}" data-portal-url="{{ $portalUrl }}" data-portal-username="{{ $clientUser->email }}">Copy access details</button>
                                <form method="POST" action="{{ route('admin.clients.portal-users.rotate', [$client, $clientUser]) }}" onsubmit="return confirm('Replace the current password? The old password will stop working immediately.')">@csrf<button class="portal-secondary-button" type="submit">Rotate password</button></form>
                                <form method="POST" action="{{ route('admin.clients.portal-users.resend', [$client, $clientUser]) }}" onsubmit="return confirm('Issue a new password and email a fresh invitation?')">@csrf<button class="portal-secondary-button" type="submit" @disabled(! $clientUser->is_active)>Resend invitation</button></form>
                                <form method="POST" action="{{ route('admin.clients.portal-users.toggle', [$client, $clientUser]) }}" onsubmit="return confirm('{{ $clientUser->is_active ? 'Deactivate this portal account?' : 'Reactivate this portal account?' }}')">@csrf<button @class(['portal-danger-button' => $clientUser->is_active, 'portal-primary-button' => ! $clientUser->is_active]) type="submit">{{ $clientUser->is_active ? 'Deactivate' : 'Activate' }}</button></form>
                            </div>
                            <details class="client-inline-editor">
                                <summary>Edit user details and role</summary>
                                <form method="POST" action="{{ route('admin.clients.portal-users.update', [$client, $clientUser]) }}">@csrf @method('PATCH')
                                    <div class="portal-form-grid">
                                        <label><span>Name</span><input name="name" value="{{ $clientUser->name }}" required></label>
                                        <label><span>Email / username</span><input type="email" name="email" value="{{ $clientUser->email }}" required></label>
                                        <label><span>Access role</span><select name="role" required>@foreach($portalRoles as $value => $label)<option value="{{ $value }}" @selected($clientUser->role === $value)>{{ $label }}</option>@endforeach</select></label>
                                    </div>
                                    <button class="portal-primary-button" type="submit">Save portal user</button>
                                </form>
                            </details>
                        </article>
                    @empty
                        <div class="portal-empty-state"><strong>No online portal has been created.</strong><span>Create the first client user to generate secure one-time credentials and the client portal link.</span></div>
                    @endforelse
                </div>

                <aside class="portal-access-create">
                    <h3>{{ $client->clientUsers->isEmpty() ? 'Create online portal' : 'Add another portal user' }}</h3>
                    <p>Each user receives their own username, role and revocable access.</p>
                    <form method="POST" action="{{ route('admin.clients.portal-users.store', $client) }}">@csrf
                        <label><span>Name</span><input name="name" value="{{ old('name', $client->contact_name) }}" required></label>
                        <label><span>Email / username</span><input type="email" name="email" value="{{ old('email', $client->email) }}" required></label>
                        <label><span>Access role</span><select name="role" required>@foreach($portalRoles as $value => $label)<option value="{{ $value }}" @selected(old('role', 'account_owner') === $value)>{{ $label }}</option>@endforeach</select></label>
                        <label class="portal-checkbox"><input type="hidden" name="send_invitation" value="0"><input type="checkbox" name="send_invitation" value="1" @checked($mailDeliveryConfigured)><span>{{ $mailDeliveryConfigured ? 'Email the invitation now' : 'Capture an invitation in the local mail log' }}</span></label>
                        <button class="portal-primary-button" type="submit">{{ $client->clientUsers->isEmpty() ? 'Create online portal' : 'Add portal user' }}</button>
                    </form>
                </aside>
            </div>

            <details class="portal-access-history">
                <summary>View access audit trail ({{ $client->accessEvents->count() }})</summary>
                <div class="client-activity-timeline">
                    @forelse($client->accessEvents as $event)
                        <article><span class="client-activity-timeline__marker"></span><div><div><strong>{{ $event->subject }}</strong><span>{{ $event->typeLabel() }}</span></div><p>{{ $event->description }}</p><small>{{ $event->created_at->format('d M Y, H:i') }} · {{ $event->actor_name ?: 'System' }}@if($event->clientUser) · {{ $event->clientUser->email }}@endif</small></div></article>
                    @empty
                        <p class="portal-empty">No access events have been recorded.</p>
                    @endforelse
                </div>
            </details>
        </section>
        @endif

        <section class="portal-panel" id="contacts">
            <div class="portal-panel__heading"><div><h2>Client contacts</h2><p>{{ $client->contacts->count() }} people connected to this account.</p></div></div>
            <div class="client-contact-grid">
                @foreach ($client->contacts as $contact)
                    <article class="client-contact-card">
                        <div class="client-contact-card__heading"><span class="portal-avatar">{{ strtoupper(substr($contact->name, 0, 1)) }}</span><div><strong>{{ $contact->name }}</strong><small>{{ collect([$contact->title, $contact->department])->filter()->implode(' · ') ?: 'Role not recorded' }}</small></div>@if($contact->is_primary)<span class="client-primary-badge">Primary</span>@endif</div>
                        <div class="client-contact-card__details">@if($contact->email)<a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>@endif @if($contact->phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $contact->phone) }}">{{ $contact->phone }}</a>@endif @if($contact->notes)<p>{{ $contact->notes }}</p>@endif</div>
                        <details class="client-inline-editor"><summary>Edit contact</summary><form method="POST" action="{{ route('admin.clients.contacts.update', [$client, $contact]) }}">@csrf @method('PATCH') @include('admin.clients.contact-fields', ['contact' => $contact])<button class="portal-primary-button" type="submit">Save contact</button></form></details>
                        <form method="POST" action="{{ route('admin.clients.contacts.destroy', [$client, $contact]) }}" onsubmit="return confirm('Remove this contact?')">@csrf @method('DELETE')<button class="portal-link-danger" type="submit">Remove contact</button></form>
                    </article>
                @endforeach
                <details class="client-contact-card client-contact-card--add" @if($client->contacts->isEmpty()) open @endif>
                    <summary><span>+</span><strong>Add another contact</strong><small>Finance, operations, executive sponsor or service owner</small></summary>
                    <form method="POST" action="{{ route('admin.clients.contacts.store', $client) }}">@csrf @include('admin.clients.contact-fields', ['contact' => new \App\Models\ClientContact])<button class="portal-primary-button" type="submit">Add contact</button></form>
                </details>
            </div>
        </section>

        <section class="portal-panel" id="engagements">
            <div class="portal-panel__heading"><div><h2>Service portfolio</h2><p>Current and completed work, owners, dates and next actions.</p></div><a href="{{ route('admin.clients.engagements.create', $client) }}">Add engagement</a></div>
            <div class="client-engagement-list">
                @forelse ($client->engagements as $engagement)
                    <article class="client-engagement-card">
                        <div class="client-engagement-card__top"><div><span>{{ $engagement->reference ?: 'Engagement' }}</span><h3>{{ $engagement->focusLabel() }}</h3><p>{{ collect([$engagement->framework, $engagement->service])->filter()->implode(' · ') }}</p></div><span class="status-pill status-pill--{{ $engagement->status }}">{{ $engagement->statusLabel() }}</span></div>
                        <div class="client-engagement-progress"><div><span>Delivery progress</span><strong>{{ $engagement->progress_percentage }}%</strong></div><i><b style="width: {{ $engagement->progress_percentage }}%"></b></i></div>
                        <div class="client-engagement-card__grid"><div><span>Consultant</span><strong>{{ $engagement->consultant_owner ?: $client->owner ?: 'Unassigned' }}</strong></div><div><span>Started</span><strong>{{ $engagement->started_at?->format('d M Y') ?: 'Not set' }}</strong></div><div @class(['is-overdue' => $engagement->target_date?->isPast() && $engagement->status !== 'completed'])><span>Target</span><strong>{{ $engagement->target_date?->format('d M Y') ?: 'Not set' }}</strong></div><div><span>Commercial ref.</span><strong>{{ $engagement->commercial_reference ?: 'Not recorded' }}</strong></div></div>
                        @if($engagement->scope)<p class="client-engagement-scope">{{ $engagement->scope }}</p>@endif
                        <div class="client-next-action"><span>Next action</span><strong>{{ $engagement->next_action ?: 'No next action recorded.' }}</strong>@if($engagement->next_action_at)<small>{{ $engagement->next_action_at->format('d M Y') }} · {{ $engagement->next_action_at->diffForHumans() }}</small>@endif</div>
                        <div class="client-engagement-card__footer"><small>Updated {{ $engagement->updated_at->diffForHumans() }}</small><div class="portal-heading-actions"><a class="portal-secondary-button" href="{{ route('admin.engagements.show', $engagement) }}">Open workspace</a>@unless($engagement->isLocked())<a class="portal-secondary-button" href="{{ route('admin.engagements.edit', $engagement) }}">Update service</a>@endunless</div></div>
                    </article>
                @empty
                    <div class="portal-empty-state"><strong>No services have been added.</strong><span>Create the first engagement to begin the client’s delivery history.</span><a class="portal-primary-button" href="{{ route('admin.clients.engagements.create', $client) }}">Add first engagement</a></div>
                @endforelse
            </div>
        </section>

        <div class="client-profile-grid client-profile-grid--lower">
            <section class="portal-panel" id="conversations">
                <div class="portal-panel__heading"><div><h2>Client conversations</h2><p>Queries from the client portal linked to services or the general account.</p></div><a href="{{ route('admin.conversations.index', ['search' => $client->company]) }}">Open inbox</a></div>
                <div class="portal-list">@forelse($client->conversationThreads as $thread)<a href="{{ route('admin.conversations.show', $thread) }}"><strong>{{ $thread->subject }}</strong><span>{{ $thread->statusLabel() }} · {{ $thread->engagement?->focusLabel() ?: 'General query' }} · {{ $thread->last_message_at?->diffForHumans() }}</span></a>@empty<p class="portal-empty">No client conversations yet.</p>@endforelse</div>
            </section>

            <section class="portal-panel" id="requests">
                <div class="portal-panel__heading"><div><h2>Linked requests</h2><p>{{ $client->enquiries->count() }} enquiries and service requests.</p></div></div>
                <div class="portal-list">
                    @forelse ($client->enquiries as $enquiry)
                        <a href="{{ route('admin.requests.show', $enquiry) }}"><strong>{{ $enquiry->focusLabel() ?: $enquiry->reference }}</strong><span>{{ $enquiry->statusLabel() }} · {{ $enquiry->reference }} · {{ $enquiry->created_at->format('d M Y') }}</span></a>
                    @empty
                        <p class="portal-empty">No linked requests yet.</p>
                    @endforelse
                </div>
            </section>

            <section class="portal-panel" id="activity">
                <div class="portal-panel__heading"><div><h2>Relationship activity</h2><p>A dated narrative of account changes and internal notes.</p></div></div>
                <form class="client-activity-form" method="POST" action="{{ route('admin.clients.activity.store', $client) }}">@csrf<input name="subject" placeholder="Activity subject" required><textarea name="body" rows="3" placeholder="What happened, what was agreed, or what should happen next?"></textarea><div><input type="date" name="occurred_at" value="{{ now()->format('Y-m-d') }}"><button class="portal-primary-button" type="submit">Add note</button></div></form>
                <div class="client-activity-timeline">
                    @forelse ($client->activities as $activity)
                        <article><span class="client-activity-timeline__marker"></span><div><div><strong>{{ $activity->subject }}</strong><span>{{ $activity->typeLabel() }}</span></div>@if($activity->body)<p>{{ $activity->body }}</p>@endif<small>{{ $activity->occurred_at->format('d M Y, H:i') }} · {{ $activity->author ?: 'System' }}@if($activity->engagement) · {{ $activity->engagement->focusLabel() }}@endif</small></div></article>
                    @empty
                        <p class="portal-empty">No account activity has been recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
