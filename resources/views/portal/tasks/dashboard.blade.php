@if($complianceProgrammes->isNotEmpty())
<section class="portal-panel compliance-tasks"><h2>Compliance operating tasks</h2><p>{{ $complianceOutstanding }} outstanding · {{ $complianceOverdue }} overdue. These track operating work separately from engagement progress and evidence approval.</p>
    @foreach($complianceProgrammes as $programme)<p><a href="{{ route('portal.tasks.index',$programme) }}">Open ISO 27001 tasks</a> · <a href="{{ route('portal.tasks.index',[$programme,'filter'=>'overdue']) }}">Overdue work</a></p>@endforeach
</section>
@endif
