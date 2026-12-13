@php
    $evidenceWorkflow=app(\App\Services\Compliance\Evidence\EvidenceWorkflow::class);
    $evidenceLinks=$evidenceWorkflow->linked($programme,$evidenceRecordId??null,$evidenceEntryId??null);
@endphp
<section class="portal-panel compliance-evidence"><h2>Linked uploaded evidence</h2>
    <p><a href="{{ route('portal.evidence.index',$programme) }}">Open evidence library</a> to upload actual records and request review. Evidence approval does not automatically change this record.</p>
    @forelse($evidenceLinks as $evidenceLink)
        @php $linkedRevision=$evidenceLink->revision; $linkedItem=$linkedRevision->item; $effective=$linkedItem->approved_revision_id===$linkedRevision->id && $evidenceWorkflow->current($programme,$linkedRevision); @endphp
        <p><a href="{{ route('portal.evidence.show',[$programme,$linkedItem]) }}">{{ $linkedRevision->data['title'] }}</a> · Evidence revision {{ $linkedRevision->number }} · {{ $effective?'Current client-approved evidence':'Historical, awaiting approval or reassessment required' }} · Observed {{ $linkedRevision->data['observed_at'] }} · Review due {{ $linkedRevision->data['review_due'] }}</p>
    @empty<p>No uploaded artifacts are linked yet. Existing evidence references remain unchanged.</p>@endforelse
    {{ $evidenceLinks->withQueryString()->links() }}
</section>
