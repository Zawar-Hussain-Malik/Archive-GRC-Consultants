@csrf
<input type="hidden" name="version" value="{{ $item->version }}">
<input type="hidden" name="revision_id" value="{{ $decisionRevision->id }}">
<input type="hidden" name="content_hash" value="{{ $decisionRevision->content_hash }}">
<label><span>Review notes and decision rationale</span><textarea name="reason" required maxlength="5000" rows="2">{{ old('reason') }}</textarea></label>
<label><input type="checkbox" name="confirm" value="1" required>
    @if(($decisionAction??'')==='return') I am returning this saved revision for correction based on the reason above. The artifact may be unavailable or quarantined.
    @elseif(($decisionAction??'')==='withdraw') I withdraw this release's suitability approval for the reason above; historical decisions remain available.
    @else I reviewed the exact file, scope, operating period, results and linked versions. This decision does not automatically confirm control effectiveness, treatment execution or risk acceptance.
    @endif
</label>
