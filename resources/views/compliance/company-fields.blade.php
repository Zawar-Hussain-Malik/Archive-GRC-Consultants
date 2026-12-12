<input type="hidden" name="version" value="{{ old('version', $profile?->version ?? 0) }}">
@if(session()->hasOldInput('version'))<div class="flash">Your unsaved input is shown below. Correct and save it before approval. If another person saved a newer draft, reload and review their changes before reapplying yours. <a href="{{ request()->routeIs('portal.*') ? route('portal.company.edit') : route('admin.compliance.company', $client) }}">Reload saved draft</a></div>@endif
<fieldset @disabled(!$canWrite) class="compliance-fieldset">
    <div class="portal-form-grid">
        @foreach(['legal_name' => 'Legal company name', 'trading_name' => 'Trading name', 'registration_number' => 'Registration reference', 'industry' => 'Industry', 'website' => 'Website URL', 'country' => 'Country', 'company_size' => 'Company size'] as $key => $label)
            <label><span>{{ $label }}</span><input name="{{ $key }}" value="{{ old($key, $data[$key] ?? '') }}" maxlength="255" @if($key === 'website') type="url" placeholder="https://example.com" @endif></label>
        @endforeach
        @foreach(['services' => 'Services and products', 'sites' => 'Sites and remote working locations', 'departments' => 'Departments', 'processes' => 'Business processes', 'systems' => 'Key systems and technology', 'suppliers' => 'Important suppliers and dependencies'] as $key => $label)
            <label class="is-wide"><span>{{ $label }}</span><small>One item per line.</small><textarea name="{{ $key }}" rows="3" maxlength="10000">{{ old($key, implode("\n", $data[$key] ?? [])) }}</textarea></label>
        @endforeach
        <label class="is-wide"><span>Business objectives</span><textarea name="business_objectives" rows="3" maxlength="10000">{{ old('business_objectives', $data['business_objectives'] ?? '') }}</textarea></label>
    </div>
    <section class="portal-panel">
        <h2>Management and responsibilities</h2>
        <p>Record actual names and designations. Include at least one responsible management person before approving the profile.</p>
        @php($people = old('people', count($data['people'] ?? []) ? $data['people'] : [['name' => '', 'title' => '', 'department' => '', 'reports_to' => '']]))
        <div data-repeater="company-people">
            @foreach($people as $index => $person)
                <div class="page-item-grid" data-item-index="{{ $index }}">
                    @foreach(['name' => 'Full name', 'title' => 'Designation', 'department' => 'Department', 'reports_to' => 'Reports to'] as $key => $label)
                        <label><span>{{ $label }}</span><input name="people[{{ $index }}][{{ $key }}]" value="{{ $person[$key] ?? '' }}" maxlength="255"></label>
                    @endforeach
                    <button type="button" class="portal-secondary-button" data-remove-item>Remove person</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="company-people">
            <div class="page-item-grid" data-item-index="__ITEM_INDEX__">
                @foreach(['name' => 'Full name', 'title' => 'Designation', 'department' => 'Department', 'reports_to' => 'Reports to'] as $key => $label)
                    <label><span>{{ $label }}</span><input name="people[__ITEM_INDEX__][{{ $key }}]" maxlength="255"></label>
                @endforeach
                <button type="button" class="portal-secondary-button" data-remove-item>Remove person</button>
            </div>
        </template>
        <button type="button" class="portal-secondary-button" data-add-item="company-people">Add person</button>
    </section>
    @if($canWrite)<div class="portal-form-actions"><button type="submit" class="portal-primary-button">Save company draft</button></div>@endif
</fieldset>
