<div class="compliance-member"><div>
    <a href="{{ route('portal.tasks.show',[$programme,$task]) }}"><strong>{{ $task->title }}</strong></a>
    <p>{{ str($task->effectiveStatus())->replace('_',' ')->headline() }} @if($task->isOverdue()) · <strong>Overdue</strong>@endif · {{ $task->owner_name }} · Due end of {{ $task->due_date->toDateString() }} ({{ $task->timezone }})</p>
    @if(in_array($task->effectiveStatus(),['open','in_review','blocked'],true) && (!$task->owner?->is_active || $task->owner?->role==='viewer'))<p>Owner unavailable or read-only. {{ $task->evidence_revision_id?'Revise the owner through source evidence and obtain client approval.':'Explicitly reassign this outstanding obligation.' }} No owner reminder will be sent.</p>@endif
    @if($task->effectiveStatus()==='blocked')<p><strong>Calendar needs attention</strong> — review the source date.</p>@endif
    @if($task->evidence_revision_id)<p>Evidence review · Approved source revision ID {{ $task->evidence_revision_id }}. Follow the evidence approval workflow.</p>@endif
</div></div>
