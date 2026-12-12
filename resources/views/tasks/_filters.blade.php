@php($currentView=$filters['view']??'list')
@once
@push('scripts')
<script src="{{ asset('js/task-filters.js') }}?v={{ filemtime(public_path('js/task-filters.js')) }}" defer></script>
@endpush
@endonce
@if($currentView !== 'board')
<nav class="preset-bar" aria-label="Bộ lọc công việc nhanh" data-live-links>
@foreach(['all'=>'Tất cả','mine'=>'Giao cho tôi','review'=>'Chờ tôi duyệt','blocked'=>'Đang bị chặn','overdue'=>'Quá hạn'] as $value=>$label)
    <a class="preset-chip {{ ($filters['preset']??'all')===$value ? 'active' : '' }}" href="{{ route($routePrefix.'.index',array_merge($routeParams,$filters,['view'=>$currentView,'preset'=>$value])) }}" @if(($filters['preset']??'all')===$value) aria-current="true" @endif>{{ $label }}</a>
@endforeach
</nav>
@endif
{{-- Every change applies at once (task-filters.js). The submit button only shows without JavaScript. --}}
<form method="GET" action="{{ route($routePrefix.'.index',$routeParams) }}" class="card task-filter-panel" data-form="task-search" data-live-filter role="search">
    <input type="hidden" name="view" value="{{ $currentView }}">
    @isset($displayMode)
        <input type="hidden" name="layout" value="{{ $displayMode }}">
        <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 10 }}">
    @endisset
    <input type="hidden" name="preset" data-filter-label="Bộ lọc nhanh" data-filter-value="{{ ['all'=>'Tất cả','mine'=>'Giao cho tôi','review'=>'Chờ tôi duyệt','blocked'=>'Đang bị chặn','overdue'=>'Quá hạn'][$filters['preset']??'all'] }}" value="{{ $filters['preset']??'all' }}">
    <div class="filter-primary">
        <div class="filter-search"><label for="q">Tìm tiêu đề hoặc mã</label><input type="search" id="q" name="q" value="{{ $filters['q']??'' }}" maxlength="200" placeholder="Tên hoặc mã công việc…" autocomplete="off"></div>
        <div class="task-status-filter"><label for="status">Trạng thái</label><select id="status" name="status"><option value="">Tất cả</option>@foreach(\App\Enums\TaskStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status']??'')===$status->value)>{{ \App\Support\UiLabels::text($status) }}</option>@endforeach</select></div>
        <div class="actions"><noscript><button type="submit">Áp dụng</button></noscript><a href="{{ route($routePrefix.'.index',array_merge($routeParams,['view'=>$currentView,'layout'=>$displayMode ?? null])) }}" class="button secondary" data-filter-reset>Xóa lọc</a></div>
    </div>
    <details class="advanced-filters" @if(($filters['archived']??'active')!=='active' || ($filters['sort']??'created_at')!=='created_at' || ($filters['direction']??'desc')!=='desc' || !empty($filters['priority']) || !empty($filters['assignee_id']) || !empty($filters['group_id']) || !empty($filters['tier'])) open @endif>
        <summary>Bộ lọc nâng cao ({{ collect($filters)->only(['priority','assignee_id','group_id','tier'])->filter()->count() }})</summary>
        <div class="filter-grid">
        <div><label for="priority">Ưu tiên</label><select id="priority" name="priority"><option value="">Tất cả</option>@foreach(\App\Enums\TaskPriority::cases() as $priority)<option value="{{ $priority->value }}" @selected(($filters['priority']??'')===$priority->value)>{{ \App\Support\UiLabels::text($priority) }}</option>@endforeach</select></div>
        <div><label for="assignee_id">Người thực hiện</label><select id="assignee_id" name="assignee_id"><option value="">{{ ($isPersonalOverview ?? false) ? 'Việc riêng và việc giao cho tôi' : 'Tất cả' }}</option>@foreach($people as $person)<option value="{{ $person->user_id }}" @selected(($filters['assignee_id']??'')===$person->user_id)>{{ $person->user->name }}</option>@endforeach</select></div>
        @if(isset($groups) && $groups->isNotEmpty())
            <div><label for="group_id">Nhóm</label><select id="group_id" name="group_id"><option value="">Tất cả nhóm</option>@foreach($groups as $g)<option value="{{ $g->id }}" @selected(($filters['group_id']??'')===$g->id)>{{ $g->code }}: {{ $g->title }}</option>@endforeach</select></div>
        @endif
        <div><label for="tier">Phân cấp việc</label><select id="tier" name="tier"><option value="">Tất cả các cấp</option><option value="groups" @selected(($filters['tier']??'')==='groups')>Nhóm</option><option value="tasks" @selected(($filters['tier']??'')==='tasks')>Công việc</option><option value="subtasks" @selected(($filters['tier']??'')==='subtasks')>Công việc con</option></select></div>
            @include('shared.list-controls',['sortOptions'=>['created_at'=>'Ngày tạo','code'=>'Mã công việc','title'=>'Tiêu đề','priority'=>'Mức ưu tiên','deadline_at'=>'Hạn hoàn thành']])

        </div>
        <p class="muted filter-help">Múi giờ làm việc: {{ $workspace->timezone }}.</p>
    </details>
</form>
