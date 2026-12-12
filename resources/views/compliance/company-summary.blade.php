<dl class="portal-info-grid">
    @foreach(['legal_name' => 'Legal name', 'trading_name' => 'Trading name', 'registration_number' => 'Registration reference', 'industry' => 'Industry', 'website' => 'Website', 'country' => 'Country', 'company_size' => 'Company size', 'services' => 'Services', 'sites' => 'Sites', 'departments' => 'Departments', 'processes' => 'Processes', 'systems' => 'Systems', 'suppliers' => 'Suppliers', 'business_objectives' => 'Business objectives'] as $key => $label)
        <div><dt>{{ $label }}</dt><dd>{{ is_array($snapshot[$key] ?? null) ? implode(' · ', $snapshot[$key]) : ($snapshot[$key] ?? 'Not recorded') }}</dd></div>
    @endforeach
</dl>
<h3>People and responsibilities</h3>
@forelse($snapshot['people'] ?? [] as $person)
    <p><strong>{{ $person['name'] ?? '' }}</strong> · {{ $person['title'] ?? '' }} @if(!empty($person['department'])) · {{ $person['department'] }} @endif @if(!empty($person['reports_to'])) · Reports to {{ $person['reports_to'] }} @endif</p>
@empty<p>No named management roles recorded.</p>@endforelse
