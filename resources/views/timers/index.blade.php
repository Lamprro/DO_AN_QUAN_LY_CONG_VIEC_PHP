<x-layout title="Giờ làm thực tế">
<div class="page-heading" style="margin-bottom: 1.25rem;">
    <h1>Giờ làm thực tế của tôi</h1>
    @if($tasksUrl)
        <a class="button secondary" href="{{ $tasksUrl }}">Mở việc đang thực hiện</a>
    @endif
</div>

<section class="card" data-page="timers">
    <div style="display: flex; flex-direction: column; gap: 1rem;">
        @forelse($entries as $entry)
            <article class="card" style="margin: 0; padding: 1.25rem; background: var(--bg-subtle) !important; border-left: 4px solid {{ !$entry->ended_at ? '#ef4444' : 'var(--primary)' }};">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                            @if(!$entry->ended_at)
                                <span class="badge badge-tone-danger">
                                    ● Đang chạy
                                </span>
                            @else
                                <span class="badge badge-tone-success">
                                    ✓ Đã hoàn tất
                                </span>
                            @endif
                            <span class="muted" style="font-family: var(--font-mono); font-size: 0.8rem;">
                                {{ $entry->started_at->timezone(auth()->user()->timezone)->format('d/m/Y H:i:s') }} → {{ $entry->ended_at ? $entry->ended_at->timezone(auth()->user()->timezone)->format('H:i:s') : 'Hiện tại' }}
                            </span>
                        </div>

                        <h3 style="margin: 0; font-size: 1.05rem;">
                            @if(\Illuminate\Support\Facades\Gate::allows('view',$entry->task))
                                <a href="{{ $entry->task->project_id
                                    ? route('workspaces.projects.tasks.show', [$entry->task->workspace_id, $entry->task->project_id, $entry->task])
                                    : route('workspaces.tasks.show', [$entry->task->workspace_id, $entry->task]) }}">
                                    {{ $entry->task->code }} — {{ $entry->task->title }}
                                </a>
                            @else
                                <span class="muted" style="font-style: italic;">Công việc không còn quyền xem</span>
                            @endif
                        </h3>
                    </div>

                    <div style="text-align: right;">
                        @if(!$entry->ended_at)
                            <form method="post" action="{{ route('timers.stop',$entry) }}" style="margin: 0;">
                                @csrf
                                <button class="danger" style="min-height: 36px; padding: 0.35rem 0.85rem; font-size: 0.85rem;">
                                    ■ Dừng ghi giờ
                                </button>
                            </form>
                        @else
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div style="font-family: var(--font-mono); font-weight: 800; font-size: 1.15rem; color: var(--text);">
                                    {{ round($entry->started_at->diffInSeconds($entry->ended_at)/60,2) }} <small style="font-size: 0.8rem; font-weight: 500;">phút</small>
                                </div>
                                @can('adjust', $entry)
                                    <a href="{{ route('timers.adjust',$entry) }}" class="button secondary" style="min-height: 34px; padding: 0.35rem 0.75rem; font-size: 0.8rem;">
                                        Điều chỉnh
                                    </a>
                                @endcan
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div style="text-align: center; padding: 3rem 1.5rem;">
                <p style="font-size: 2rem; margin-bottom: 0.5rem;">⏱️</p>
                <h3>Chưa có phiên ghi giờ nào</h3>
                <p class="muted">Mở một công việc đang thực hiện được giao cho bạn, rồi chọn “Bắt đầu bấm giờ”.</p>
            </div>
        @endforelse
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $entries->links() }}
    </div>
</section>
</x-layout>
