<nav class="portal-heading-actions" aria-label="Compliance tasks">
    <a class="portal-secondary-button" href="{{ route('portal.tasks.index',$programme) }}">Compliance tasks</a>
    <a class="portal-secondary-button" href="{{ route('portal.tasks.schedules',$programme) }}">Recurring schedules</a>
    <a class="portal-secondary-button" href="{{ route('portal.evidence.index',$programme) }}">Evidence library</a>
    <a href="{{ route('portal.modules.show',$programme) }}">Module workspace</a>
</nav>
