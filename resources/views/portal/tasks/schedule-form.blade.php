@csrf
@if($schedule) @method('PATCH')<input type="hidden" name="version" value="{{ old('version',$schedule->version) }}">@else<input type="hidden" name="request_key" value="{{ old('request_key',(string)\Illuminate\Support\Str::uuid()) }}">@endif
<div class="portal-form-grid">
    <label class="is-wide"><span>Activity title</span><input name="title" required maxlength="255" value="{{ old('title',$schedule?->title) }}"></label>
    <label class="is-wide"><span>Instructions and expected operating results</span><textarea name="instructions" required maxlength="5000" rows="3">{{ old('instructions',$schedule?->instructions) }}</textarea></label>
    <label><span>Accountable owner</span><select name="owner_user_id" required><option value="">Choose</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(old('owner_user_id',$schedule?->owner_user_id)==$user->id)>{{ $user->name }} · #{{ $user->id }}</option>@endforeach</select></label>
    <label><span>Remind this many days before due</span><input type="number" name="remind_days_before" min="0" max="90" required value="{{ old('remind_days_before',$schedule?->remind_days_before??7) }}"></label>
    @unless($schedule)
        <label><span>Cadence</span><select name="cadence" required>@foreach(['once'=>'One time','days'=>'Days','weeks'=>'Weeks','months'=>'Calendar months','years'=>'Calendar years'] as $key=>$label)<option value="{{ $key }}" @selected(old('cadence','months')===$key)>{{ $label }}</option>@endforeach</select></label>
        <label><span>Every (use 1 for one-time tasks)</span><input type="number" name="interval" required min="1" max="365" value="{{ old('interval',1) }}"></label>
        <label><span>First due date / calendar anchor</span><input type="date" name="anchor_date" required min="2000-01-01" value="{{ old('anchor_date') }}"></label>
        <label><span>Due-date timezone</span><select name="timezone" required>@foreach(\DateTimeZone::listIdentifiers() as $zone)<option value="{{ $zone }}" @selected(old('timezone',auth('client')->user()->timezone??'UTC')===$zone)>{{ $zone }}</option>@endforeach</select></label>
        <p class="is-wide">Backdated anchors create outstanding missed periods. They never claim historical work was completed. Calendar months retain the original anchor day where possible. A generated local date skipped by a timezone change rolls forward to the next existing date, with its original date and adjustment recorded; each period remains separate.</p>
    @endunless
    <label class="is-wide"><span>Reason for this schedule decision</span><textarea name="{{ $schedule?'reason':'change_reason' }}" required maxlength="2000" rows="2">{{ old($schedule?'reason':'change_reason') }}</textarea></label>
</div>
<button class="portal-primary-button">{{ $schedule?'Save future-period settings':'Create task schedule' }}</button>
