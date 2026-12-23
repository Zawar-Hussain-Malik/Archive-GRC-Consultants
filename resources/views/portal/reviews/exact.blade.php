@csrf
<input type="hidden" name="version" value="{{ $review->version }}"><input type="hidden" name="content_hash" value="{{ $review->content_hash }}">
<label><span>Reason for this action</span><textarea name="reason" required maxlength="2000" rows="2">{{ $formValue('reason') }}</textarea></label>
<label><input type="checkbox" name="confirm" value="1" required> I reviewed this exact saved record and confirm this action.</label>
