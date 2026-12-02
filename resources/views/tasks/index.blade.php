<x-layout title="Công việc">
<div class="page-heading">
    <div>
        <p class="eyebrow">{{ $project?->name ?? $workspace->name }}</p>
        <h1>Công việc</h1>
    </div>
    @if($canCreate)
        <a class="button" data-create-shortcut data-task-panel href="{{ route($routePrefix.'.create', $routeParams) }}">+ Tạo công việc</a>
    @endif
</div>
@include('tasks._view-nav')
@include('tasks._overview-note')
@include('tasks._filters')
@include('tasks._saved-filters')

@php
    $hierarchy = $displayMode === 'hierarchy';
@endphp
<div class="page-heading">
    <div class="actions">
        <label class="bulk-select-all"><input type="checkbox" id="bulk-select-page"> Chọn tất cả</label>
        <span role="status">{{ $hierarchy ? $scopeTasks->count() : $tasks->total() }} công việc</span>
    </div>
    <div class="actions">
        @if($hierarchy && $scopeTasks->isNotEmpty())
            <button type="button" id="btn-expand-all" class="button secondary compact">Mở rộng hết</button>
            <button type="button" id="btn-collapse-all" class="button secondary compact">Thu gọn hết</button>
        @endif
        <nav class="actions" aria-label="Cách hiển thị công việc">
            @foreach(['hierarchy' => 'Dạng cây', 'flat' => 'Dạng bảng'] as $mode => $label)
                <a class="button compact {{ $displayMode === $mode ? 'primary' : 'secondary' }}"
                   @if($displayMode === $mode) aria-current="page" @endif
                   href="{{ route($routePrefix.'.index', array_merge($routeParams, $filters, ['layout' => $mode])) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</div>

@include('tasks._bulk-bar')

@php
    $membersList = collect($people ?? [])->map(fn($p) => [
        'id' => $p->user_id,
        'name' => $p->user->name,
        'email' => $p->user->email ?? '',
    ])->values();
@endphp
<script id="workspace-members-data" type="application/json">{!! json_encode($membersList) !!}</script>
<script id="deadline-presets-data" type="application/json">{!! json_encode($deadlinePresets ?? []) !!}</script>

<section class="card table-wrap mobile-data-table task-list" data-page="tasks-index">
    <table class="jira-task-table">
        <thead>
            <tr>
                <th class="task-col-select">Chọn</th>
                <th class="task-col-title">Công việc</th>
                <th class="task-col-parent">Thuộc Nhóm / Cha</th>
                <th class="task-col-status">Trạng thái</th>
                <th class="task-col-assignee">Người thực hiện</th>
                <th class="task-col-deadline">Hạn hoàn thành</th>
                <th class="task-col-actions">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @if(($displayMode ?? 'hierarchy') === 'hierarchy')
                @if(($scopeTasks ?? collect())->isEmpty())
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <h2>Chưa có công việc phù hợp</h2>
                                <p>Thử bỏ bớt bộ lọc hoặc tạo công việc đầu tiên.</p>
                                @if($canCreate)
                                    <a class="button" data-task-panel href="{{ route($routePrefix.'.create', $routeParams) }}">+ Tạo công việc</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @else
                    {{-- 1. Hiển thị các cụm Group cha (Epics) --}}
                    @foreach($visibleGroups as $group)
                        @php
                            $groupRoutePrefix = $group->project_id ? 'workspaces.projects.tasks' : 'workspaces.tasks';
                            $groupRouteParams = $group->project_id ? [$group->workspace_id, $group->project_id] : [$group->workspace_id];
                            $groupTasks = ($nodes ?? collect())->get($group->id, collect());
                            $p = ($groupsProgress ?? [])[$group->id] ?? ['done' => 0, 'total' => 0, 'percent' => 0];
                        @endphp
                        <tr class="jira-epic-cluster-header" data-epic-id="{{ $group->id }}">
                            <td data-label="Chọn" class="task-col-select">
                                @if(auth()->user()->can('update', $group) || auth()->user()->can('archive', $group))
                                    <input type="checkbox" form="bulk-tasks" name="items[{{ $group->id }}]" value="{{ $group->revision }}" aria-label="Chọn {{ $group->title }}">
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td colspan="6">
                                <div class="epic-cluster-bar">
                                    <div class="epic-cluster-left">
                                        <button type="button" class="btn-toggle-group" data-toggle-group="{{ $group->id }}" aria-expanded="true" data-collapsed="false" title="Mở rộng / Thu gọn nhóm">▼</button>
                                        <span aria-hidden="true" style="font-size: 1.15rem; flex-shrink: 0;">📁</span>
                                        <a href="{{ route($groupRoutePrefix.'.show', [...$groupRouteParams, $group]) }}" class="epic-cluster-link">
                                            <span class="jira-issue-code jira-issue-code--epic">{{ $group->code }}</span>
                                            <span>{{ $group->title }}</span>
                                        </a>
                                        <span class="badge" style="background: rgba(99, 102, 241, 0.14); color: var(--primary); font-weight: 700;">Nhóm</span>
                                        <x-status :value="$group->status" />
                                    </div>
                                    <div class="epic-cluster-right">
                                        <div class="group-progress-wrapper" data-group-progress="{{ $group->id }}" style="font-size: 0.8125rem; color: var(--text-muted); display: inline-flex; align-items: center; gap: 8px;">
                                            <span>Tiến độ: <strong class="done-count">{{ $p['done'] }}</strong>/<span class="total-count">{{ $p['total'] }}</span> việc (<span class="percent-val">{{ $p['percent'] }}</span>%)</span>
                                            <div class="epic-progress-track">
                                                <div class="progress-bar-fill epic-progress-fill" style="width: {{ $p['percent'] }}%;"></div>
                                            </div>
                                        </div>
                                        @can('addChild', $group)
                                            <a class="button secondary compact task-action-btn" data-task-panel href="{{ route($routePrefix.'.create', [...$routeParams, 'parent_task_id' => $group->id]) }}">
                                                + Thêm Task vào nhóm
                                            </a>
                                        @endcan
                                        @can('update', $group)
                                            <a class="button secondary compact task-action-btn" data-task-panel href="{{ route($groupRoutePrefix.'.edit', [...$groupRouteParams, $group]) }}">Sửa</a>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @if($groupTasks->isEmpty())
                            <tr data-group-owner="{{ $group->id }}">
                                <td></td>
                                <td colspan="6" class="epic-empty-cell">Chưa có task nào trong nhóm này. Nhấn "+ Thêm Task vào nhóm" để tạo.</td>
                            </tr>
                        @else
                            @foreach($groupTasks as $childTask)
                                @php
                                    $subtasks = ($nodes ?? collect())->get($childTask->id, collect());
                                @endphp
                                @include('tasks._row', [
                                    'task' => $childTask,
                                    'tier' => 2,
                                    'parentTitle' => $group->title,
                                    'groupOwnerId' => $group->id,
                                    'hasSubtasks' => $subtasks->isNotEmpty(),
                                ])
                                @foreach($subtasks as $subtask)
                                    @include('tasks._row', [
                                        'task' => $subtask,
                                        'tier' => 3,
                                        'parentTitle' => $childTask->title,
                                        'groupOwnerId' => $group->id,
                                        'subtaskOwnerId' => $childTask->id,
                                    ])
                                @endforeach
                            @endforeach
                        @endif
                    @endforeach

                    {{-- 2. Hiển thị các công việc độc lập (không thuộc group nào) --}}
                    @php
                        $standaloneTasks = ($nodes ?? collect())->get('root', collect())->where('task_type', '!=', \App\Enums\TaskType::GROUP);
                    @endphp
                    @if($standaloneTasks->isNotEmpty())
                        @if($visibleGroups->isNotEmpty())
                            <tr class="jira-epic-cluster-header jira-epic-cluster-header--standalone">
                                <td></td>
                                <td colspan="6" style="font-weight: 700; color: var(--text);">
                                    Công việc chưa phân nhóm ({{ $standaloneTasks->count() }})
                                </td>
                            </tr>
                        @endif
                        @foreach($standaloneTasks as $standaloneTask)
                            @php
                                $subtasks = ($nodes ?? collect())->get($standaloneTask->id, collect());
                            @endphp
                            @include('tasks._row', [
                                'task' => $standaloneTask,
                                'tier' => 2,
                                'hasSubtasks' => $subtasks->isNotEmpty(),
                            ])
                            @foreach($subtasks as $subtask)
                                @include('tasks._row', [
                                    'task' => $subtask,
                                    'tier' => 3,
                                    'parentTitle' => $standaloneTask->title,
                                    'subtaskOwnerId' => $standaloneTask->id,
                                ])
                            @endforeach
                        @endforeach
                    @endif
                @endif
            @else
                {{-- Bảng phẳng --}}
                @forelse($tasks as $task)
                    @include('tasks._row', ['task' => $task, 'tier' => $task->parent ? ($task->parent->parent ? 3 : 2) : 2])
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <h2>Chưa có công việc phù hợp</h2>
                                <p>Thử bỏ bớt bộ lọc hoặc tạo công việc đầu tiên.</p>
                                @if($canCreate)
                                    <a class="button" data-task-panel href="{{ route($routePrefix.'.create', $routeParams) }}">+ Tạo công việc</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            @endif
        </tbody>
    </table>
</section>

@unless($hierarchy)
    <div class="task-pagination">{{ $tasks->links() }}</div>
@endunless
</x-layout>
