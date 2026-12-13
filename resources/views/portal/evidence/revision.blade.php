<h3>Revision {{ $revision->number }} · {{ $revision->data['title'] }}</h3>
<dl class="portal-info-grid">
    @foreach(\App\Services\Compliance\Evidence\EvidenceWorkflow::FIELDS as $field)
        <div><dt>{{ str($field)->replace('_',' ')->headline() }}</dt><dd class="compliance-prewrap">{{ $revision->data[$field] }}</dd></div>
    @endforeach
</dl>
<p>{{ $revision->created_by_name }} · {{ $revision->created_at }} · {{ $revision->change_reason }}</p>
<p>Company baseline {{ $revision->data['sources']['company_revision_id'] }} · Activation {{ $revision->data['sources']['activation_id'] }}</p>
<p>Artifact #{{ $revision->artifact_id }} · {{ $revision->artifact->original_name }} · {{ $revision->artifact->size_bytes }} bytes · {{ $revision->artifact->mime_type }}</p>
<p>{{ $revision->artifact->scan_status==='unavailable'?'Scanner unavailable':str($revision->artifact->scan_status)->headline() }} · {{ $revision->artifact->scan_message }} · {{ $revision->artifact->scanned_at }}</p>
<p>File disposal due {{ $revision->artifact->expires_at }} · Selected retention {{ $revision->artifact->retention_days }} days · {{ $revision->artifact->retention_reason }} @if($revision->artifact->disposed_at) · Disposed {{ $revision->artifact->disposed_at }} @endif</p>
<p class="compliance-hash">File SHA-256 {{ $revision->artifact->sha256 }}</p>
<p class="compliance-hash">Revision SHA-256 {{ $revision->content_hash }}</p>
<ul>
    @foreach($revision->links as $link)
        <li>@if($link->record_id){{ str($link->snapshot['type'])->headline() }} · {{ $link->snapshot['title'] }} · release {{ $link->snapshot['number'] }} (revision ID {{ $link->record_revision_id }})@else{{ $link->snapshot['reference'] }} · decision v{{ $link->entry_version }} · {{ $link->snapshot['applicability'] }} · {{ $link->snapshot['description'] }}@endif</li>
    @endforeach
</ul>
@php $available=true; try{$workflow->available($revision->artifact);}catch(\Throwable){$available=false;} @endphp
@if($available)
    <p><a href="{{ route('portal.evidence.download',[$programme,$item,$revision]) }}">Download exact artifact for revision {{ $revision->number }}</a></p>
@else
    <p>Unavailable — quarantined, expired, disposed, missing or changed artifact. Historical metadata and decisions remain available.</p>
@endif
@foreach($revision->decisions as $decision)<p>{{ str($decision->decision)->headline() }} · {{ $decision->actor_name }} · {{ $decision->created_at }} · {{ $decision->reason }}</p>@endforeach
