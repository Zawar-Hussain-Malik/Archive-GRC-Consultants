@csrf
<div class="portal-form-grid">
    <label>
        <span>Company name</span>
        <input name="company" value="{{ old('company', $client->company ?? '') }}" required>
    </label>
    <label>
        <span>Primary contact</span>
        <input name="contact_name" value="{{ old('contact_name', $client->contact_name ?? '') }}" required>
    </label>
    <label>
        <span>Email address</span>
        <input type="email" name="email" value="{{ old('email', $client->email ?? '') }}" required>
    </label>
    <label>
        <span>Phone</span>
        <input name="phone" value="{{ old('phone', $client->phone ?? '') }}">
    </label>
    <label>
        <span>Website</span>
        <input name="website" value="{{ old('website', $client->website ?? '') }}">
    </label>
    <label>
        <span>Industry</span>
        <input name="industry" value="{{ old('industry', $client->industry ?? '') }}">
    </label>
    <label>
        <span>Location</span>
        <input name="location" value="{{ old('location', $client->location ?? '') }}">
    </label>
    <label>
        <span>Status</span>
        <select name="status">
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $client->status ?? 'prospect') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Owner</span>
        <input name="owner" value="{{ old('owner', $client->owner ?? auth()->user()->name) }}">
    </label>
    <label>
        <span>Source</span>
        <input name="source" value="{{ old('source', $client->source ?? 'Portal') }}">
    </label>
    <label class="portal-checkbox">
        <input type="checkbox" name="case_study_candidate" value="1" @checked(old('case_study_candidate', $client->case_study_candidate ?? false))>
        <span>Case-study candidate</span>
    </label>
    <label>
        <span>Last contact</span>
        <input type="date" name="last_contact_at" value="{{ old('last_contact_at', optional($client->last_contact_at ?? null)->format('Y-m-d')) }}">
    </label>
    <label>
        <span>Next review</span>
        <input type="date" name="next_review_at" value="{{ old('next_review_at', optional($client->next_review_at ?? null)->format('Y-m-d')) }}">
    </label>
    <label class="is-wide">
        <span>Standards</span>
        <input name="standards" value="{{ old('standards', implode(', ', $client->standards ?? [])) }}" placeholder="ISO 9001, ISO 14001">
    </label>
    <label class="is-wide">
        <span>Tags</span>
        <input name="tags" value="{{ old('tags', implode(', ', $client->tags ?? [])) }}" placeholder="Retainer, Growth account">
    </label>
    <label class="is-wide">
        <span>Internal notes</span>
        <textarea name="notes" rows="5">{{ old('notes', $client->notes ?? '') }}</textarea>
    </label>
</div>
