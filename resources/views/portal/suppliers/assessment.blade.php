<p>Reviewed on {{ $assessment->data['reviewed_on'] }} · Recommendation: <strong>{{ str($assessment->data['recommendation'])->headline() }}</strong>.</p>
@foreach(['scope_reviewed'=>'Actual scope reviewed','requirements_assessment'=>'Requirements assessment','performance_assessment'=>'Service performance','changes_incidents'=>'Changes and incidents','assurance_assessment'=>'Supplier assurance reviewed','limitations'=>'Limitations','evidence_reference'=>'Evidence and report references'] as $key=>$label)<h4>{{ $label }}</h4><p class="compliance-prewrap">{{ $assessment->data[$key] }}</p>@endforeach
@if(!empty($assessment->data['evidence_revision_id']))<p>Uploaded evidence release #{{ $assessment->data['evidence_revision_id'] }}.</p>@endif
@if($assessment->data['recommendation']!=='acceptable')<p>Required follow-up: {{ $assessment->data['followup_action'] }} · {{ $assessment->data['followup_owner_name'] }} · Due {{ $assessment->data['followup_due_date'] }}.</p>@endif
<p>Submitted by {{ $assessment->submitted_by_name }} at {{ $assessment->created_at }}.</p>
@if($assessment->approved_at)<p>Client decision: <strong>{{ str($assessment->decision)->headline() }}</strong> · {{ $assessment->approved_by_name }} · {{ $assessment->approved_at }}.</p><p class="compliance-prewrap">{{ $assessment->decision_basis }}</p>@endif
<p class="compliance-hash">{{ $assessment->content_hash }}</p>
