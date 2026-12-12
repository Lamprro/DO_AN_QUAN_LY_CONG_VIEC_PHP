@foreach($branchChildren as $childTask)
    @php
        $subtasks = ($nodes ?? collect())->get($childTask->id, collect());
    @endphp
    @include('tasks._row', [
        'task' => $childTask,
        'tier' => 2,
        'parentTitle' => $branchRoot->title,
        'groupOwnerId' => $branchRoot->id,
        'hasSubtasks' => $subtasks->isNotEmpty(),
    ])
    @foreach($subtasks as $subtask)
        @include('tasks._row', [
            'task' => $subtask,
            'tier' => 3,
            'parentTitle' => $childTask->title,
            'groupOwnerId' => $branchRoot->id,
            'subtaskOwnerId' => $childTask->id,
        ])
    @endforeach
@endforeach
