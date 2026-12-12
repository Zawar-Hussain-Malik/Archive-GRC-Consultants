@if($profile?->currentRevision)
    <section class="portal-panel">
        <h2>Approved company baseline</h2>
        <p>Revision {{ $profile->currentRevision->number }} · Approved by {{ $profile->currentRevision->approved_by_name }} on {{ $profile->currentRevision->approved_at->format('d M Y H:i') }}.</p>
        @include('compliance.company-summary', ['snapshot' => $profile->currentRevision->data])
    </section>
    <section class="portal-panel">
        <h2>Approval history</h2>
        @foreach($profile->revisions as $revision)
            <details><summary>Revision {{ $revision->number }} · {{ $revision->approved_by_name }} · {{ $revision->approved_at->format('d M Y H:i') }}</summary>@include('compliance.company-summary', ['snapshot' => $revision->data])</details>
        @endforeach
    </section>
@endif
