@foreach(\App\Services\Compliance\Operations\OperationFields::schema($kind,$phase) as $key=>$field)
@php($current=$formValue($key,$saved[$key]??($key==='timezone'?'UTC':'')))
<label><span>{{ $field['label'] }}</span>
@if(in_array($field['type'],['person','authority','select'],true))<select name="{{ $key }}"><option value="">Choose / leave blank while drafting</option>@if($field['type']==='select')@foreach($field['options'] as $option)<option value="{{ $option }}" @selected($current===$option)>{{ str($option)->headline() }}</option>@endforeach @else @foreach($field['type']==='authority'?$authorities:$people as $person)<option value="{{ $person->id }}" @selected((string)$current===(string)$person->id)>{{ $person->name }} · #{{ $person->id }}</option>@endforeach @endif</select>
@elseif($field['type']==='textarea')<textarea name="{{ $key }}" rows="3" maxlength="8000">{{ $current }}</textarea>
@else<input type="{{ $field['type']==='timezone'?'text':$field['type'] }}" name="{{ $key }}" value="{{ $current }}" @if(in_array($field['type'],['text','timezone'],true)) maxlength="{{ $field['type']==='text'?255:100 }}" @endif @if($field['type']==='number') min="1" step="1" @endif>
@endif</label>
@endforeach
<p>Save partial facts first; submit the exact saved revision when complete. Each body is limited to64KiB. Reference detailed source material rather than pasting full reports. No live systems or external communications are operated here.</p>
