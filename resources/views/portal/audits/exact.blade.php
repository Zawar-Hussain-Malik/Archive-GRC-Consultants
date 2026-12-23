@csrf
<input type="hidden" name="version" value="{{ $record->version }}"><input type="hidden" name="content_hash" value="{{ $record->content_hash }}">
<label><span>Reason for this action</span><textarea name="reason" required maxlength="2000" rows="2">{{ old('reason') }}</textarea></label>
<label><input type="checkbox" name="confirm" value="1" required> I reviewed this exact record and confirm this decision.</label>
