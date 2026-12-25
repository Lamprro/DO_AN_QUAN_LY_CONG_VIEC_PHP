@push('styles')
<link rel="stylesheet" href="{{ asset('css/plan-tree.css') }}?v={{ filemtime(public_path('css/plan-tree.css')) }}">
@endpush
@push('scripts')
<script defer src="{{ asset('js/plan-tree.js') }}?v={{ filemtime(public_path('js/plan-tree.js')) }}"></script>
@endpush
@php
    $duration = static fn ($minutes) => trim((intdiv((int)$minutes,60) ? intdiv((int)$minutes,60).' giờ ' : '').($minutes % 60 ? ($minutes % 60).' phút' : ''));
    $kinds = isset($diff) && $parent ? collect($diff['rows'])->where('kind','!=','omitted')->keyBy('ref') : collect();
@endphp
<section class="card plan-tree" aria-label="Cây công việc trong kế hoạch">
    <div class="pt-heading">
        <div>
            <h2>{{ $treeTitle ?? 'Cây công việc' }}</h2>
            <p class="muted">{{ $tree['counts']->get('GROUP',0) }} nhóm · {{ $tree['counts']->get('WORK',0) }} công việc · {{ $tree['counts']->get('MILESTONE',0) }} cột mốc
                @if($tree['minutes']) · {{ $duration($tree['minutes']) }} dự kiến @endif
            </p>
        </div>
        @if($tree['children']->isNotEmpty())
            <div class="pt-buttons" hidden>
                <button class="secondary" type="button" data-open="1">Mở tất cả</button>
                <button class="secondary" type="button" data-open="0">Thu gọn</button>
            </div>
        @endif
    </div>
    @if($tree['children']->has(''))
        @include('plans._branch', ['root'=>'','depth'=>0])
    @else
        <p class="muted">Chưa có công việc trong phiên bản này.</p>
    @endif
</section>
