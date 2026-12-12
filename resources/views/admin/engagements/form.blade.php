@csrf

<section class="client-form-section">
    <div class="client-form-section__heading"><span>01</span><div><h2>Service definition</h2><p>Name the work and connect it to a service and framework.</p></div></div>
    <div class="portal-form-grid">
        <label class="is-wide"><span>Engagement title</span><input name="title" value="{{ old('title', $engagement->title) }}" placeholder="e.g. ISO 45001 implementation — two depots"></label>
        <label><span>Framework</span><select name="framework"><option value="">Not specified</option>@foreach ($frameworkOptions as $framework)<option value="{{ $framework }}" @selected(old('framework', $engagement->framework) === $framework)>{{ $framework }}</option>@endforeach</select></label>
        <label><span>Service</span><select name="service"><option value="">Not specified</option>@foreach ($serviceOptions as $service)<option value="{{ $service }}" @selected(old('service', $engagement->service) === $service)>{{ $service }}</option>@endforeach</select></label>
        <label class="is-wide"><span>Scope</span><textarea name="scope" rows="4" placeholder="Define the sites, processes, teams and expected result included in this engagement.">{{ old('scope', $engagement->scope) }}</textarea></label>
    </div>
</section>

<section class="client-form-section">
    <div class="client-form-section__heading"><span>02</span><div><h2>Ownership &amp; commercial reference</h2><p>Make responsibility and the agreed work easy to identify.</p></div></div>
    <div class="portal-form-grid">
        <label><span>Consultant owner</span><input name="consultant_owner" value="{{ old('consultant_owner', $engagement->consultant_owner ?: $client->owner) }}"></label>
        <label><span>Commercial reference</span><input name="commercial_reference" value="{{ old('commercial_reference', $engagement->commercial_reference) }}" placeholder="Proposal, PO or contract reference"></label>
    </div>
</section>

<section class="client-form-section">
    <div class="client-form-section__heading"><span>03</span><div><h2>Status &amp; dates</h2><p>Keep the current state, progress and delivery timing aligned.</p></div></div>
    <div class="portal-form-grid">
        <label><span>Status</span><select name="status">@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $engagement->status) === $value)>{{ $label }}</option>@endforeach</select></label>
        <label><span>Current delivery stage</span><select name="current_stage">@foreach ($stages as $value => $label)<option value="{{ $value }}" @selected(old('current_stage', $engagement->current_stage ?: 'discovery') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label><span>Progress percentage</span><input type="number" name="progress_percentage" min="0" max="100" value="{{ old('progress_percentage', $engagement->progress_percentage) }}" required></label>
        <label><span>Started</span><input type="date" name="started_at" value="{{ old('started_at', $engagement->started_at?->format('Y-m-d')) }}"></label>
        <label><span>Target completion</span><input type="date" name="target_date" value="{{ old('target_date', $engagement->target_date?->format('Y-m-d')) }}"></label>
        <label><span>Completed</span><input type="date" name="completed_at" value="{{ old('completed_at', $engagement->completed_at?->format('Y-m-d')) }}"></label>
    </div>
</section>

<section class="client-form-section">
    <div class="client-form-section__heading"><span>04</span><div><h2>Delivery update</h2><p>Record what is happening now and what should happen next.</p></div></div>
    <div class="portal-form-grid">
        <label class="is-wide"><span>Current update</span><textarea name="notes" rows="5" placeholder="Summarise progress, decisions, risks and current state.">{{ old('notes', $engagement->notes) }}</textarea></label>
        <label class="is-wide"><span>Client-facing progress summary</span><textarea name="client_summary" rows="4" placeholder="A plain-language summary the client can read in their portal.">{{ old('client_summary', $engagement->client_summary) }}</textarea></label>
        <label class="is-wide"><span>Next action</span><textarea name="next_action" rows="3" placeholder="A clear next action with an expected outcome.">{{ old('next_action', $engagement->next_action) }}</textarea></label>
        <label class="is-wide"><span>Client-facing next action</span><textarea name="client_next_action" rows="3" placeholder="What the client should expect or do next.">{{ old('client_next_action', $engagement->client_next_action) }}</textarea></label>
        <label><span>Next action due</span><input type="date" name="next_action_at" value="{{ old('next_action_at', $engagement->next_action_at?->format('Y-m-d')) }}"></label>
    </div>
</section>
