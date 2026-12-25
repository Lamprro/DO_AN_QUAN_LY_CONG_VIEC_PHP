<ul class="pt-list">
@foreach($tree['children']->get($root, []) as $item)
    @php
        $ref = $item['ref'];
        $type = $item['task_type'] ?? 'WORK';
        $branch = $tree['children']->get($ref,collect());
        $who = $tree['users'][$item['assignee_id'] ?? ''] ?? 'Chưa phân công';
        $reviewer = $tree['users'][$item['reviewer_id'] ?? ''] ?? 'Chưa chỉ định';
        $incoming = $tree['waiting']->get($ref,collect());
        $times = $tree['slots']->get($ref,collect());
        $result = $simulation[$ref] ?? null;
        $tag = $result['action'] ?? $kinds->get($ref)['kind'] ?? '';
        $priority = $item['priority'] ?? 'medium';
    @endphp
    <li>
        <details class="pt-node pt-{{ $type }}" @if($branch->isNotEmpty()) open @endif>
            <summary>
                <span class="pt-name">
                    <svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                        @if($type==='GROUP')
                            <path d="M2 6a2 2 0 0 1 2-2h6l2 3h8a2 2 0 0 1 2 2v10H2Z"/>
                        @elseif($type==='MILESTONE')
                            <path d="M12 2 22 12 12 22 2 12Z"/>
                        @else
                            <rect x="4" y="4" width="16" height="16" rx="3"/><path d="m8 12 3 3 5-6"/>
                        @endif
                    </svg>
                    <b>{{ $ref }}</b>
                    <span>{{ $item['title'] }}</span>
                </span>
                <span class="pt-info">
                    @if($tag && $tag!=='unchanged')
                        <span class="badge">{{ ['added'=>'Thêm','changed'=>'Đã sửa','create'=>'Tạo mới','update'=>'Cập nhật'][$tag] }}</span>
                    @endif
                    @if($type==='GROUP')
                        <span>{{ $branch->count() }} mục</span>
                    @else
                        <span>{{ $who }}</span>
                        <span class="pt-priority pt-{{ $priority }}">{{ \App\Support\UiLabels::text($priority) }}</span>
                        <b>{{ $type==='MILESTONE' ? 'Cột mốc' : ($duration($item['estimate_minutes'] ?? 0) ?: '—') }}</b>
                    @endif
                </span>
            </summary>
            <div class="pt-body">
                @if(!empty($item['description']))<p>{{ $item['description'] }}</p>@endif
                @if($type!=='GROUP')<div><b>Người duyệt</b> {{ $reviewer }}</div>@endif
                @foreach($incoming as $edge)
                    <div><b>Chờ hoàn tất</b> {{ $edge['predecessor'] }} · {{ $tree['byRef']->get($edge['predecessor'])['title'] ?? '' }}
                        @if($edge['lag_minutes']) · Chờ thêm {{ $duration($edge['lag_minutes']) }} @endif
                    </div>
                @endforeach
                @foreach($times as $slot)
                    @continue(empty($slot['starts_at']) || empty($slot['ends_at']))
                    @php
                        $start = \Carbon\CarbonImmutable::parse($slot['starts_at'], $workspace->timezone);
                        $end = \Carbon\CarbonImmutable::parse($slot['ends_at'], $workspace->timezone);
                    @endphp
                    <div><b>Lịch dự kiến</b> {{ $start->format('d/m/Y · H:i') }} – {{ $end->format($end->isSameDay($start) ? 'H:i' : 'd/m/Y · H:i') }}</div>
                @endforeach
                @if($result && $tag==='update' && $result['changes'])
                    @include('plans._changes',['fields'=>$result['changes'],'formatted'=>true])
                @endif
            </div>
            @if($branch->isNotEmpty() && $depth + 1 < config('tasks.max_depth'))
                @include('plans._branch',['root'=>$ref,'depth'=>$depth+1])
            @endif
        </details>
    </li>
@endforeach
</ul>
