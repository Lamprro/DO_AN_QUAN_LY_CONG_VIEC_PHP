@php
    $isOverdue = $task->deadline_at?->isPast() && !in_array($task->status->value, ['DONE', 'CANCELLED']);
    $hasOpenBlocker = ($task->relationLoaded('blockers') ? $task->blockers : $task->blockers()->where('status', 'open')->get())->where('status', 'open')->isNotEmpty();
    $dependencies = $task->relationLoaded('incomingDependencies') ? $task->incomingDependencies : $task->incomingDependencies()->with('predecessor')->get();
    $isWaitingPredecessor = $dependencies->contains(fn($d) => $d->predecessor && $d->predecessor->status->value !== 'DONE');
@endphp
@if($isOverdue || $hasOpenBlocker || $isWaitingPredecessor)
    <div class="task-alert-pills task-impact-alerts">
        @if($isOverdue)
            <span class="task-alert-pill task-alert-pill--overdue alert-overdue" title="Công việc chưa hoàn thành nhưng đã quá hạn chót!">
                ⚠️ Quá hạn
            </span>
        @endif
        @if($hasOpenBlocker)
            <span class="task-alert-pill task-alert-pill--overdue alert-blocker" title="Công việc đang có trở ngại (Blocker) chưa được giải quyết!">
                🛑 Blocker đang mở
            </span>
        @endif
        @if($isWaitingPredecessor)
            <span class="task-alert-pill task-alert-pill--blocked alert-predecessor" title="Đang chờ công việc tiền nhiệm hoàn thành trước!">
                ⏳ Chờ công việc tiền nhiệm
            </span>
        @endif
    </div>
@endif
