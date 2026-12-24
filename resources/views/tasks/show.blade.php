<x-layout :title="$task->title">
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/jira-task.css') }}">
@endpush

@php
    $canMove = auth()->user()->can('execute', $task) || auth()->user()->can('review', $task);
    $isOverdue = $task->deadline_at && $task->deadline_at->isPast() && in_array($task->status->value, ['TODO', 'IN_PROGRESS', 'REVIEW'], true);
    $activityTabs = ['' => 'Tất cả', 'COMMENT' => 'Bình luận', 'HISTORY' => 'Lịch sử thay đổi', 'ATTACHMENT' => 'Tệp đính kèm'];
    $activeActivityType = request('activity_type', '') ?: '';
@endphp

<div class="jira-issue-view collapsible-right-layout" data-page="task-show" data-task-id="{{ $task->id }}" data-right-pane-layout data-right-pane-storage="wm_right_pane_collapsed:task-show">
    <div class="jira-issue-main">
        <nav class="breadcrumbs" aria-label="Đường dẫn công việc">
            <a href="{{ route('workspaces.show', $workspace) }}">{{ $workspace->name }}</a>
            <span aria-hidden="true">›</span>
            @if($project)
                <a href="{{ route('workspaces.projects.show', [$workspace, $project]) }}">{{ $project->name }}</a>
            @else
                <a href="{{ route($routePrefix.'.index', $routeParams) }}">Công việc cá nhân</a>
            @endif
            @if($task->parent)
                <span aria-hidden="true">›</span>
                @if($task->parent->parent)
                    <a href="{{ route($routePrefix.'.show', [...$routeParams, $task->parent->parent]) }}">{{ $task->parent->parent->code }}</a>
                    <span aria-hidden="true">›</span>
                @endif
                <a href="{{ route($routePrefix.'.show', [...$routeParams, $task->parent]) }}">{{ $task->parent->code }}</a>
            @endif
            <span aria-hidden="true">›</span><span aria-current="page">{{ $task->code }}</span>
        </nav>

        <header class="jira-issue-header" style="background: transparent;">
            @if($task->parent)
                <div class="jira-parent-lozenge" style="margin-bottom: 8px; font-size: 0.85rem;">
                    <span class="muted">Thuộc {{ $task->parent->task_type->value === 'GROUP' ? 'nhóm (Epic)' : 'công việc cha' }}:</span>
                    <a href="{{ route($routePrefix.'.show', [...$routeParams, $task->parent]) }}" style="font-weight: 600; color: var(--primary); text-decoration: none;">
                        {{ $task->parent->task_type->value === 'GROUP' ? '📁' : '↳' }} {{ $task->parent->code }} — {{ $task->parent->title }}
                    </a>
                </div>
            @endif
            <div class="jira-issue-code-bar">
                <span class="jira-issue-code">{{ $task->code }}</span>
                <span class="badge">{{ $task->task_type->value === 'GROUP' ? 'NHÓM (EPIC)' : ($task->parent ? ($task->parent->parent ? 'SUB-TASK (CẤP 3)' : 'TASK (CẤP 2)') : 'CÔNG VIỆC CHUẨN') }}</span>
                <span class="status-pill status-{{ strtolower(str_replace('_', '-', $task->status->value)) }}">{{ \App\Support\UiLabels::text($task->status->value) }}</span>
                <span class="badge">Mức ưu tiên: {{ \App\Support\UiLabels::text($task->priority->value) }}</span>
                @if($task->archived_at)<span class="badge">Đã lưu trữ</span>@endif
            </div>
            <div style="margin-top: 8px;">
                @include('tasks._alerts', ['task' => $task])
            </div>
            <h1 class="jira-issue-title">{{ $task->title }}</h1>
        </header>

        <div class="jira-action-toolbar" role="group" aria-label="Thao tác công việc">
            @can('update', $task)
                <a class="jira-action-btn primary" data-task-panel data-panel-url="{{ route($routePrefix.'.edit', [...$routeParams, $task]) }}" href="{{ route($routePrefix.'.edit', [...$routeParams, $task]) }}">Sửa nhanh</a>
                <a class="jira-action-btn" href="{{ route($routePrefix.'.edit', [...$routeParams, $task]) }}">Chỉnh sửa đầy đủ</a>
            @endcan
            @if($canMove && $task->task_type->value !== 'GROUP')
                <a class="jira-action-btn" data-task-panel href="{{ route($routePrefix.'.status.edit', [...$routeParams, $task]) }}">Đổi trạng thái</a>
            @endif
            @if($task->task_type->value==='WORK' && $task->status->value==='IN_PROGRESS' && $task->assignee_id===auth()->id() && auth()->user()->can('execute',$task))
                <form method="post" action="{{ route('workspaces.timer.start', [$workspace, $task]) }}">
                    @csrf
                    <button type="submit" class="jira-action-btn">Bắt đầu bấm giờ</button>
                </form>
            @endif
            @if($canScheduleTask)
                <a class="jira-action-btn" href="{{ route('workspaces.calendar.create', [$workspace, 'project_id' => $project?->id, 'task_id' => $task->id]) }}">Xếp lịch</a>
            @endif
            <div class="right-pane-header-controls">
                <button type="button"
                        class="right-pane-toggle"
                        data-right-pane-toggle
                        aria-controls="task-detail-sidebar"
                        aria-expanded="true"
                        data-label-expanded="Thu gọn bảng phải"
                        data-label-collapsed="Mở rộng bảng phải"
                        title="Đóng gọn hoặc mở rộng cột thông tin công việc để tăng diện tích nội dung">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="2.5" width="12" height="11" rx="2"/>
                        <line x1="10" y1="2.5" x2="10" y2="13.5"/>
                        <polyline points="5.5 6 8 8 5.5 10"/>
                    </svg>
                    <span data-right-pane-label>Thu gọn bảng phải</span>
                </button>
            </div>
        </div>

        <section class="jira-desc-card" aria-labelledby="task-description-heading">
            <h2 id="task-description-heading" class="jira-activity-heading">Mô tả</h2>
            <p class="jira-desc-content">{{ filled($task->description) ? $task->description : 'Chưa có mô tả chi tiết' }}</p>
        </section>

        <section class="jira-section" aria-labelledby="task-subtasks-heading">
            <div class="jira-desc-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
                    <h2 id="task-subtasks-heading" class="jira-activity-heading" style="margin: 0;">
                        {{ $task->task_type->value === 'GROUP' ? 'Danh sách công việc thuộc nhóm' : 'Công việc con (Sub-tasks) & Tiến độ' }}
                        <span class="badge">{{ $subtasks->count() }}</span>
                    </h2>
                    @can('addChild', $task)
                        <a class="button secondary" data-task-panel href="{{ route($routePrefix.'.create', [...$routeParams, 'parent_task_id' => $task->id]) }}">
                            + {{ $task->task_type->value === 'GROUP' ? 'Thêm công việc (Task)' : 'Thêm việc con (Sub-task)' }}
                        </a>
                    @else
                        @if($task->parent && $task->parent->parent)
                            <span class="muted" style="font-size: 0.8rem;">Đã đạt cấp sâu nhất (Sub-task cấp 3)</span>
                        @endif
                    @endcan
                </div>
                @if($task->status->value === 'DONE')
                    <p class="muted">Công việc đã hoàn thành: khóa chỉnh sửa và thêm việc con.</p>
                @endif
                <ul class="jira-subtask-list">
                    @forelse($subtasks as $subtask)
                        <li>
                            <div style="display: flex; align-items: center; gap: 8px; min-width: 0; flex-wrap: wrap;">
                                <a href="{{ route($routePrefix.'.show', [...$routeParams, $subtask]) }}">
                                    <span class="jira-issue-code">{{ $subtask->code }}</span>
                                    <strong>{{ $subtask->title }}</strong>
                                </a>
                                @if($subtask->assignee)
                                    <span class="muted text-xs">👤 {{ $subtask->assignee->name }}</span>
                                @endif
                                @if($subtask->estimate_minutes)
                                    <span class="muted text-xs">⏱ {{ $subtask->estimate_minutes }}p</span>
                                @endif
                            </div>
                            <span class="status-pill status-{{ strtolower(str_replace('_', '-', $subtask->status->value)) }}">{{ \App\Support\UiLabels::text($subtask->status->value) }}</span>
                        </li>
                    @empty
                        <li class="muted">Chưa có công việc con nào. Nhấn nút thêm phía trên để tạo.</li>
                    @endforelse
                </ul>
            </div>
            @include('tasks.workflow', ['jiraSection' => 'progress'])
        </section>

        <section class="jira-section" aria-labelledby="task-constraints-heading">
            <h2 id="task-constraints-heading">Ràng buộc / Chặn</h2>
            @include('tasks.workflow', ['jiraSection' => 'constraints'])
        </section>

        <section class="jira-desc-card" data-jira-activities data-jira-activity-type="{{ $activeActivityType }}" aria-labelledby="task-activity-heading">
            <h2 id="task-activity-heading" class="jira-activity-heading">Hoạt động</h2>
            <nav class="jira-tabs" role="tablist" aria-label="Hoạt động công việc">
                @foreach($activityTabs as $type => $label)
                    <a id="jira-tab-{{ $type ?: 'ALL' }}" class="jira-tab-btn {{ $activeActivityType === $type ? 'active' : '' }}" role="tab" aria-selected="{{ $activeActivityType === $type ? 'true' : 'false' }}" aria-controls="jira-activity-pane" tabindex="{{ $activeActivityType === $type ? '0' : '-1' }}" data-jira-tab="{{ $type }}" href="{{ route($routePrefix.'.show', [...$routeParams, $task, 'activity_type' => $type]) }}#task-activity-heading">{{ $label }}</a>
                @endforeach
            </nav>
            <div id="jira-activity-pane" class="jira-tab-pane active" role="tabpanel" aria-labelledby="jira-tab-{{ $activeActivityType ?: 'ALL' }}" tabindex="0">
                @include('tasks.workflow', ['jiraSection' => 'discussion'])
                @include('tasks.workflow', ['jiraSection' => 'activities'])
            </div>
            <p class="muted" role="status" data-jira-tab-status></p>
        </section>

        <details class="jira-desc-card">
            <summary>Luồng xử lý và phân tích hạn chót</summary>
            @include('tasks._journey')
            @include('tasks._deadline')
        </details>
        @include('tasks._collaboration')
    </div>

    <aside id="task-detail-sidebar" class="jira-issue-sidebar right-pane-aside" aria-label="Thông tin công việc">
        <section class="jira-sidebar-section" aria-labelledby="task-assignment-heading">
            <h2 id="task-assignment-heading">Chi tiết phân công & Cấu trúc</h2>
            @if($task->parent)
                <div class="jira-detail-row">
                    <span class="jira-detail-label">Thuộc nhóm / Cha</span>
                    <span class="jira-detail-value">
                        <a href="{{ route($routePrefix.'.show', [...$routeParams, $task->parent]) }}" style="font-weight: 600; color: var(--primary); text-decoration: none;">
                            {{ $task->parent->code }}
                        </a>
                    </span>
                </div>
            @endif
            @if($task->task_type->value === 'WORK')
                @if($canAssign && auth()->user()->can('update', $task))
                    <a class="button secondary compact" href="{{ route($routePrefix.'.edit', [...$routeParams, $task]) }}#assignee_id">Giao việc</a>
                @else
                    <p class="muted">{{ $task->status->value === 'DONE' ? 'Việc đã hoàn thành nên đã khóa phân công.' : 'Bạn không có quyền đổi phân công cho việc này.' }}</p>
                @endif
                <p class="muted">Bắt đầu dự kiến · {{ $task->planned_start_at?->setTimezone($workspace->timezone)->format('d/m/Y H:i') ?? 'Chưa đặt' }}<br>Bắt đầu thực tế · {{ $task->started_at?->setTimezone($workspace->timezone)->format('d/m/Y H:i') ?? 'Chưa ghi nhận' }}</p>
            @endif
            @foreach(['Người thực hiện' => $task->assignee, 'Người kiểm duyệt' => $task->reviewer, 'Người tạo' => $task->creator] as $label => $person)
                <div class="jira-detail-row">
                    <span class="jira-detail-label">{{ $label }}</span>
                    <span class="jira-detail-value jira-person">
                        @if($person)
                            <span class="jira-person-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($person->name, 0, 1)) }}</span>
                        @endif
                        <span>{{ $person?->name ?? 'Chưa phân công' }}</span>
                    </span>
                </div>
            @endforeach
        </section>

        <section class="jira-sidebar-section" id="task-time" tabindex="-1" aria-labelledby="task-time-heading">
            <h2 id="task-time-heading">Thời gian</h2>
            <div class="jira-detail-row">
                <span class="jira-detail-label">Ước lượng thời gian</span>
                <span class="jira-detail-value">{{ $task->estimate_minutes !== null ? $task->estimate_minutes.' phút' : 'Chưa có' }}</span>
            </div>
            <div class="jira-detail-row">
                <span class="jira-detail-label">Hạn hoàn thành</span>
                <span class="jira-detail-value {{ $isOverdue ? 'jira-overdue' : '' }}">
                    @if($task->deadline_at)
                        <time datetime="{{ $task->deadline_at->toIso8601String() }}">{{ $task->deadline_at->setTimezone($workspace->timezone)->format('d/m/Y H:i') }}</time>
                    @else
                        Chưa có
                    @endif
                    @if($isOverdue)<small>Đã quá hạn</small>@endif
                </span>
            </div>
            <p class="muted"><small>Múi giờ: {{ $workspace->timezone }}</small></p>
            <a class="jira-action-btn" href="{{ route('timers.index') }}">Xem bộ đếm giờ của tôi</a>
        </section>

        @if(auth()->user()->can('archive', $task) || (auth()->user()->can('delete', $task) && $deletable))
            <section class="jira-sidebar-section" aria-labelledby="task-other-actions-heading">
                <h2 id="task-other-actions-heading">Hành động khác</h2>
                @can('archive', $task)
                    <details>
                        <summary>{{ $task->archived_at ? 'Khôi phục công việc' : 'Lưu trữ công việc' }}</summary>
                        <p class="muted">Lưu trữ để ẩn khỏi danh sách chính mà vẫn bảo toàn toàn bộ lịch sử.</p>
                        <form method="POST" action="{{ route($routePrefix.($task->archived_at ? '.restore' : '.archive'), [...$routeParams, $task]) }}" data-form="task-archive" data-confirm="Xác nhận thay đổi lưu trữ công việc này?">
                            @csrf
                            <button type="submit" class="secondary">{{ $task->archived_at ? 'Khôi phục' : 'Lưu trữ công việc' }}</button>
                        </form>
                    </details>
                @endcan
                @can('delete', $task)
                    @if($deletable)
                        <details>
                            <summary class="jira-overdue">Xóa công việc nháp</summary>
                            <p class="muted">Chỉ xóa được công việc chưa bắt đầu, không có việc con, trao đổi, lịch hoặc dữ liệu liên quan.</p>
                            <form method="POST" action="{{ route($routePrefix.'.destroy', [...$routeParams, $task]) }}" data-form="task-delete" data-confirm="Xóa vĩnh viễn công việc nháp này?">
                                @csrf
                                @method('DELETE')
                                <button class="danger" type="submit">Xóa vĩnh viễn</button>
                            </form>
                        </details>
                    @endif
                @endcan
            </section>
        @endif
    </aside>
</div>

@push('scripts')
<script>
(() => {
    let pendingRequest;
    // Delegation survives the shared task panel's refresh of main content.
    document.addEventListener('click', async (event) => {
        const tab = event.target.closest('[data-jira-tab]');
        if (!tab || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const root = tab.closest('[data-jira-activities]');
        const pane = root.querySelector('[role="tabpanel"]');
        pendingRequest?.abort();
        const request = new AbortController();
        pendingRequest = request;
        pane.setAttribute('aria-busy', 'true');
        root.querySelector('[data-jira-tab-status]').textContent = 'Đang tải hoạt động…';
        try {
            const response = await fetch(tab.href, { signal: request.signal, headers: { Accept: 'text/html' }, cache: 'no-store' });
            if (!response.ok || response.redirected) throw new Error('load');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const activities = page.querySelector('#task-activities');
            if (!activities) throw new Error('content');
            if (!root.isConnected || request.signal.aborted) return;
            const current = root.querySelector('#task-activities');
            // Never discard an unsaved edit in an activity form.
            if ([...current.querySelectorAll('textarea')].some(field => field.value !== field.defaultValue)) {
                root.querySelector('[data-jira-tab-status]').textContent = 'Hãy lưu bình luận đang sửa trước khi chuyển mục hoạt động.';
                return;
            }
            current.replaceWith(document.importNode(activities, true));
            root.dataset.jiraActivityType = tab.dataset.jiraTab;
            root.querySelectorAll('[data-jira-tab]').forEach((item) => {
                const selected = item === tab;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', String(selected));
                item.tabIndex = selected ? 0 : -1;
            });
            pane.setAttribute('aria-labelledby', tab.id);
            history.replaceState(history.state, '', tab.href);
            window.WorkUI?.mount(root.querySelector('#task-activities'));
            root.querySelector('[data-jira-tab-status]').textContent = 'Đã tải mục ' + tab.textContent.trim() + '.';
        } catch (error) {
            if (error.name !== 'AbortError') {
                root.querySelector('[data-jira-tab-status]').textContent = 'Không tải được hoạt động. Vui lòng thử lại hoặc mở liên kết trong thẻ mới.';
            }
        } finally {
            if (pendingRequest === request) pane.removeAttribute('aria-busy');
        }
    });
    document.addEventListener('keydown', (event) => {
        const tab = event.target.closest('[data-jira-tab]');
        if (!tab || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const tabs = [...tab.closest('[role="tablist"]').querySelectorAll('[data-jira-tab]')];
        const index = tabs.indexOf(tab);
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
        tabs[next].focus();
        tabs[next].click();
    });
})();
</script>
@endpush
</x-layout>
