@php
    $data=$item?->latestRevision?->data??[];
    $savedLinks=$item?->latestRevision?->links??collect();
@endphp
@csrf
@if($item)
    @method('PATCH')
    <input type="hidden" name="version" value="{{ old('version',$item->version) }}">
@else
    <input type="hidden" name="request_key" value="{{ old('request_key',(string)\Illuminate\Support\Str::uuid()) }}">
@endif
<input type="hidden" name="company_revision_id" value="{{ old('company_revision_id',$sources['company_revision_id']??'') }}">
<input type="hidden" name="activation_id" value="{{ old('activation_id',$sources['activation_id']??'') }}">
<input type="hidden" name="link_form" value="1">
<input type="hidden" name="expected_policy_hash" value="{{ old('expected_policy_hash',$workflow->policyHash($policy)) }}">
@if($policy)<p>New files: {{ $policy->retention_days }} days · {{ $policy->reason }}. Providing a new file confirms these current terms. Reusing an existing artifact keeps its original disposal date and terms.</p>@else<p>An administrator must select evidence retention before a new file can be provided.</p>@endif
@foreach($records as $choice)
    <input type="hidden" name="record_versions[{{ $choice->id }}]" value="{{ old('record_versions.'.$choice->id,$choice->approved_revision_id) }}">
@endforeach
@foreach($controls as $choice)
    <input type="hidden" name="control_versions[{{ $choice->id }}]" value="{{ old('control_versions.'.$choice->id,$choice->version) }}">
    <input type="hidden" name="control_hashes[{{ $choice->id }}]" value="{{ old('control_hashes.'.$choice->id,$choice->content_hash) }}">
@endforeach
<fieldset class="compliance-fieldset" @disabled(!$canEdit || !$sources || (!$item && !$policy))>
    <div class="portal-form-grid">
        <label><span>Evidence title</span><input name="title" maxlength="255" required value="{{ old('title',$data['title']??'') }}"></label>
        <label><span>Accountable owner</span><select name="owner_user_id" required><option value="">Choose</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(old('owner_user_id',$data['owner_user_id']??null)==$user->id)>{{ $user->name }}</option>@endforeach</select></label>
        @foreach(['activity'=>'Activity being evidenced','scope'=>'Scope, system and sites','source'=>'Source and collection details','frequency'=>'Required collection frequency','notes'=>'Actual results, limitations and assessment notes'] as $field=>$label)
            <label class="is-wide"><span>{{ $label }}</span><textarea name="{{ $field }}" required maxlength="5000" rows="2">{{ old($field,$data[$field]??'') }}</textarea></label>
        @endforeach
        @foreach(['period_start'=>'Operating period start','period_end'=>'Operating period end','observed_at'=>'Observed on','review_due'=>'Evidence review due'] as $field=>$label)
            <label><span>{{ $label }}</span><input type="date" name="{{ $field }}" required value="{{ old($field,$data[$field]??'') }}"></label>
        @endforeach
        <label class="is-wide"><span>{{ $item?'Replacement file (optional; leave empty to reuse the exact prior artifact)':'Evidence file' }}</span><input type="file" name="document" accept=".pdf,.docx,.xlsx,.csv,.txt,.png,.jpg,.jpeg" @required(!$item)><small>Up to {{ min(20480,config('documents.max_upload_kb'))/1024 }} MB. Files stay private and local. No archive extraction or external AI processing.</small></label>
        <label class="is-wide"><span>Linked approved risks and treatment plans</span><select name="record_ids[]" multiple size="6">
            @foreach($records as $choice)<option value="{{ $choice->id }}" @selected(in_array($choice->id,old('record_ids',$savedLinks->pluck('record_id')->filter()->all())))>{{ str($choice->kind)->headline() }} · {{ $choice->approvedRevision->data['fields']['title'] }} · release {{ $choice->approvedRevision->number }} (ID {{ $choice->approved_revision_id }})</option>@endforeach
        </select></label>
        <label class="is-wide"><span>Linked control decisions</span><select name="control_ids[]" multiple size="6">
            @foreach($controls as $choice)<option value="{{ $choice->id }}" @selected(in_array($choice->id,old('control_ids',$savedLinks->pluck('entry_id')->filter()->all())))>{{ $choice->control_key }} · v{{ $choice->version }} · {{ $choice->applicability }} · {{ $choice->description }}</option>@endforeach
        </select><small>Select one or more controls, risks or plans. Links capture the exact versions shown. A file can support multiple targets when its scope and period are suitable.</small></label>
        <label class="is-wide"><span>What changed and why?</span><textarea name="change_reason" required maxlength="2000" rows="2">{{ old('change_reason') }}</textarea></label>
        <label class="is-wide"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> I am authorised to provide this artifact for local processing and the selected retention period. I reviewed its scope, period and linked records.</label>
    </div>
    <button class="portal-primary-button" type="submit">Save evidence draft</button>
</fieldset>
