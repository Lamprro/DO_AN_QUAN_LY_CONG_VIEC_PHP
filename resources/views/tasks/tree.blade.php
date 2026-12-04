<x-layout title="Cây công việc — {{ $project?->name ?? $workspace->name }}">
<div class="page-heading">
    <h1>Cây phân rã công việc (WBS)</h1>
    <div class="actions" aria-label="Hiển thị các nhánh">
        <button type="button" id="btn-tree-expand-all" class="secondary">Mở rộng tất cả</button>
        <button type="button" id="btn-tree-collapse-all" class="secondary">Thu gọn tất cả</button>
    </div>
</div>

@include('tasks._view-nav',['taskView'=>'tree'])
@include('tasks._overview-note', ['taskView' => 'tree'])

{{-- Thống kê tiến độ WORK lá --}}
<section class="card" style="padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <div style="font-weight: 700; font-size: 0.9375rem; color: var(--color-text); display: flex; align-items: center; gap: 0.5rem;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--color-primary);"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Tiến độ hoàn thành các công việc (WORK lá)
        </div>
        <div style="font-size: 1.125rem; font-weight: 700; color: var(--color-primary); font-family: var(--font-mono);">
            {{ $progress['percent'] }}%
        </div>
    </div>

    <div style="background: var(--color-surface-hover); height: 10px; border-radius: 9999px; overflow: hidden; border: 1px solid var(--color-border); margin-bottom: 0.5rem;">
        <div style="height: 100%; width: {{ min(100, max(0, $progress['percent'])) }}%; background: linear-gradient(90deg, var(--color-primary), #10b981); border-radius: 9999px; transition: width 0.3s ease;"></div>
    </div>

    <div style="display: flex; justify-content: space-between; font-size: 0.8125rem; color: var(--color-text-muted);">
        <span>Đã hoàn tất: <strong>{{ $progress['done'] }}/{{ $progress['total'] }}</strong> {{ $progress['method']==='estimate' ? 'phút ước lượng' : 'công việc' }}</span>
        <span>{{ $progress['method']==='count' ? 'Tính theo số lượng (do có task chưa có ước lượng)' : 'Tính theo thời lượng ước lượng' }} (loại trừ các task đã hủy)</span>
    </div>
</section>

<section class="card" data-page="task-tree" style="padding: 1.5rem;">
    @include('tasks.tree-node', ['parentId' => 'root', 'visited' => []])
</section>
</x-layout>
