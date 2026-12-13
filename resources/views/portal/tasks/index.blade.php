@extends('layouts.portal')
@section('title','Compliance tasks')
@section('content')
<div class="portal-page compliance-tasks">
    <div class="portal-page-heading"><div><p class="portal-kicker">ISO 27001</p><h1>Compliance tasks</h1><p>Track actual operating work and evidence reviews with accountable owners and explicit due dates.</p></div></div>
    @include('portal.tasks.nav')
    <section class="portal-metrics"><article class="portal-metric"><span>Outstanding</span><strong>{{ $outstanding }}</strong></article><article class="portal-metric"><span>Overdue</span><strong>{{ $overdue }}</strong></article><article class="portal-metric"><span>Awaiting client review</span><strong>{{ $review }}</strong></article></section>
    <section class="portal-panel"><form method="GET" class="portal-form"><div class="portal-form-grid"><label><span>Show tasks</span><select name="filter">@foreach(['outstanding'=>'Outstanding work','overdue'=>'Overdue','in_review'=>'Awaiting client review','completed'=>'Completed','all'=>'All tasks and history'] as $key=>$label)<option value="{{ $key }}" @selected($filter===$key)>{{ $label }}</option>@endforeach</select></label><label><input type="checkbox" name="mine" value="1" @checked(request()->boolean('mine'))> Only tasks assigned to me</label></div><button class="portal-secondary-button">Filter tasks</button></form>
        @forelse($tasks as $task) @include('portal.tasks.row') @empty<p>No tasks match this view.</p>@endforelse
        {{ $tasks->withQueryString()->links() }}
    </section>
    <p>Due dates end in each task's displayed timezone. Reminders appear in this portal only. Completion records an activity; evidence, control implementation and risk acceptance retain their own approval workflows.</p>
</div>
@endsection
