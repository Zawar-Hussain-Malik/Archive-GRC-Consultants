@csrf
<input type="hidden" name="version" value="{{ old('version',$task->version) }}">
<input type="hidden" name="submission_hash" value="{{ old('submission_hash',$task->submission_hash) }}">
<label><span>Decision reason</span><textarea name="reason" required maxlength="5000" rows="2">{{ old('reason') }}</textarea></label>
<label><input type="checkbox" name="confirm" value="1" required> {{ $confirmation??'I confirm this exact task decision and its reason. Activity completion does not change evidence approval, implemented controls or risk acceptance.' }}</label>
