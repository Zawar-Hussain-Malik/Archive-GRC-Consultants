@php $evidencePolicy=\Illuminate\Support\Facades\DB::table('evidence_policies')->where('client_id',$client->id)->first(); @endphp
<section class="portal-panel compliance-evidence"><h2>Evidence file retention</h2><p>Select a documented period before evidence uploads are enabled. This applies to future files; metadata revisions do not renew file retention. Holds pause disposal. Historical decisions remain after artifact disposal.</p>
    <form method="POST" action="{{ route('admin.compliance.evidence-policy',$client) }}" class="portal-form">@csrf
        <label><span>Evidence artifacts — retention days</span><input type="number" name="retention_days" min="1" max="3650" required value="{{ $evidencePolicy?->retention_days }}"></label>
        <label><span>Documented basis/reason</span><textarea name="reason" required maxlength="2000">{{ $evidencePolicy?->reason }}</textarea></label>
        <button class="portal-secondary-button">Set evidence retention</button>
    </form>
    <form method="GET" class="portal-form"><label><span>Find evidence by item ID for disposal hold</span><input type="number" name="evidence_id" min="1" value="{{ is_scalar(request('evidence_id'))?request('evidence_id'):'' }}"></label><button class="portal-secondary-button">Find evidence item</button></form>
    @php $evidenceQuery=\App\Models\EvidenceItem::where('client_id',$client->id); $findId=request('evidence_id'); if(is_scalar($findId) && ctype_digit((string)$findId)){$evidenceQuery->whereKey((int)$findId);} @endphp
    @foreach($evidenceQuery->latest('id')->limit(20)->get() as $evidence)
        <details><summary>Evidence #{{ $evidence->id }} · {{ $evidence->title }} · {{ $evidence->on_hold?'On hold':'No disposal hold' }}</summary><form method="POST" action="{{ route('admin.compliance.evidence-hold',[$client,$evidence]) }}" class="portal-form">@csrf<input type="hidden" name="hold_version" value="{{ $evidence->hold_version }}"><input type="hidden" name="on_hold" value="{{ $evidence->on_hold?'0':'1' }}"><label><span>Hold/release reason</span><input name="reason" required maxlength="2000"></label><button class="portal-secondary-button">{{ $evidence->on_hold?'Release evidence hold':'Hold evidence disposal' }}</button></form></details>
    @endforeach
</section>
