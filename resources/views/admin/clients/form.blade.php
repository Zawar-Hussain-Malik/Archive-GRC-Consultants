@csrf

<section class="client-form-section">
    <div class="client-form-section__heading"><span>01</span><div><h2>Organisation</h2><p>Core identity and account classification.</p></div></div>
    <div class="portal-form-grid">
        <label><span>Trading or company name</span><input name="company" value="{{ old('company', $client->company ?? '') }}" required></label>
        <label><span>Legal name</span><input name="legal_name" value="{{ old('legal_name', $client->legal_name ?? '') }}"></label>
        <label><span>Industry</span><input name="industry" value="{{ old('industry', $client->industry ?? '') }}"></label>
        <label>
            <span>Company size</span>
            <select name="company_size">
                <option value="">Not specified</option>
                @foreach ($companySizes as $value => $label)
                    <option value="{{ $value }}" @selected(old('company_size', $client->company_size ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label><span>Website</span><input name="website" value="{{ old('website', $client->website ?? '') }}" placeholder="https://example.com"></label>
        <label>
            <span>Account tier</span>
            <select name="account_tier">
                @foreach ($accountTiers as $value => $label)
                    <option value="{{ $value }}" @selected(old('account_tier', $client->account_tier ?? 'standard') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label><span>Status</span><select name="status">@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $client->status ?? 'prospect') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label><span>Source</span><input name="source" value="{{ old('source', $client->source ?? 'Portal') }}"></label>
    </div>
</section>

<section class="client-form-section">
    <div class="client-form-section__heading"><span>02</span><div><h2>Primary contact &amp; ownership</h2><p>The person and consultant responsible for the relationship.</p></div></div>
    <div class="portal-form-grid">
        <label><span>Primary contact</span><input name="contact_name" value="{{ old('contact_name', $client->contact_name ?? '') }}" required></label>
        <label><span>Email address</span><input type="email" name="email" value="{{ old('email', $client->email ?? '') }}" required></label>
        <label><span>Phone</span><input name="phone" value="{{ old('phone', $client->phone ?? '') }}"></label>
        <label><span>Relationship owner</span><input name="owner" value="{{ old('owner', $client->owner ?? auth()->user()->name) }}"></label>
        <label><span>Last contact</span><input type="date" name="last_contact_at" value="{{ old('last_contact_at', optional($client->last_contact_at ?? null)->format('Y-m-d')) }}"></label>
        <label><span>Next review</span><input type="date" name="next_review_at" value="{{ old('next_review_at', optional($client->next_review_at ?? null)->format('Y-m-d')) }}"></label>
        <label class="portal-checkbox"><input type="checkbox" name="case_study_candidate" value="1" @checked(old('case_study_candidate', $client->case_study_candidate ?? false))><span>Case-study candidate</span></label>
    </div>
</section>

<section class="client-form-section">
    <div class="client-form-section__heading"><span>03</span><div><h2>Location</h2><p>Registered or primary operating address.</p></div></div>
    <div class="portal-form-grid">
        <label class="is-wide"><span>Location summary</span><input name="location" value="{{ old('location', $client->location ?? '') }}" placeholder="Melbourne, VIC"></label>
        <label class="is-wide"><span>Address line 1</span><input name="address_line_1" value="{{ old('address_line_1', $client->address_line_1 ?? '') }}"></label>
        <label class="is-wide"><span>Address line 2</span><input name="address_line_2" value="{{ old('address_line_2', $client->address_line_2 ?? '') }}"></label>
        <label><span>City</span><input name="city" value="{{ old('city', $client->city ?? '') }}"></label>
        <label><span>State or region</span><input name="state_region" value="{{ old('state_region', $client->state_region ?? '') }}"></label>
        <label><span>Postal code</span><input name="postal_code" value="{{ old('postal_code', $client->postal_code ?? '') }}"></label>
        <label><span>Country</span><input name="country" value="{{ old('country', $client->country ?? 'Australia') }}"></label>
    </div>
</section>

<section class="client-form-section">
    <div class="client-form-section__heading"><span>04</span><div><h2>Compliance relationship</h2><p>Framework coverage and the account narrative.</p></div></div>
    <div class="portal-form-grid">
        <label class="is-wide"><span>Standards</span><input name="standards" value="{{ old('standards', implode(', ', $client->standards ?? [])) }}" placeholder="ISO 9001, ISO 14001"></label>
        <label class="is-wide"><span>Tags</span><input name="tags" value="{{ old('tags', implode(', ', $client->tags ?? [])) }}" placeholder="Retainer, Growth account"></label>
        <label class="is-wide"><span>Relationship summary</span><textarea name="relationship_summary" rows="4" placeholder="A concise account overview, current objectives and important context.">{{ old('relationship_summary', $client->relationship_summary ?? '') }}</textarea></label>
        <label class="is-wide"><span>Internal notes</span><textarea name="notes" rows="5">{{ old('notes', $client->notes ?? '') }}</textarea></label>
    </div>
</section>
