@csrf
<input type="hidden" name="version" value="{{ $record->version }}">
@if($record instanceof \App\Models\SupplierReviewPeriod)<input type="hidden" name="submission_id" value="{{ $record->latest_submission_id }}"><input type="hidden" name="content_hash" value="{{ $record->latestSubmission?->content_hash }}">@else<input type="hidden" name="revision_id" value="{{ $record->latest_revision_id }}"><input type="hidden" name="content_hash" value="{{ $record->latestRevision->content_hash }}">@endif
<label><span>Reason for this action</span><textarea name="reason" required maxlength="2000" rows="2">{{ $formValue('reason') }}</textarea></label><label><input type="checkbox" name="confirm" value="1" required> I reviewed this exact saved profile or assessment, its sources and limitations.</label>
