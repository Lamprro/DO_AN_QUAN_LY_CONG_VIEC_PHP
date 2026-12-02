<x-layout title="Không gian làm việc">
<div class="page-heading" style="margin-bottom: 1.5rem;">
    <div>
        <h1>Không gian làm việc</h1>
    </div>
    <div class="actions">
        <a class="button" href="{{ route('workspaces.create') }}">
            <span>+</span> Tạo không gian nhóm
        </a>
    </div>
</div>

<form action="{{ route('workspaces.index') }}" method="GET" class="card" data-form="workspace-search" style="margin-bottom: 1.5rem; padding: 1.25rem;">
    <div style="display: flex; gap: 0.75rem; align-items: flex-end; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 200px;">
            <label for="q">Tên không gian</label>
            <input id="q" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" maxlength="160" placeholder="Tìm theo tên…" style="width: 100%;">
        </div>
        <input type="hidden" name="per_page" value="{{ $workspaces->perPage() }}">
        <div style="display: flex; gap: 0.5rem;">
            <button type="submit">Tìm kiếm</button>
            @if(request()->filled('q'))
                <a href="{{ route('workspaces.index', ['per_page' => $workspaces->perPage()]) }}" class="button secondary">Xóa tìm kiếm</a>
            @endif
        </div>
    </div>
</form>

<section data-page="workspaces-index">
    <div class="grid">
        @forelse($workspaces as $workspace)
            <article class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <span class="badge {{ $workspace->kind->value === 'team' ? 'badge-tone-info' : 'badge-tone-neutral' }}">
                            {{ $workspace->kind->value === 'team' ? 'Nhóm' : 'Cá nhân' }}
                        </span>

                    </div>
                    <h2 style="font-size: 1.2rem; margin-bottom: 0.5rem;">
                        <a href="{{ route('workspaces.show',$workspace) }}" style="text-decoration: none;">{{ $workspace->name }}</a>
                    </h2>
                    <p class="muted" style="font-size: 0.85rem; margin-bottom: 1rem;">
                        Múi giờ: <strong>{{ $workspace->timezone }}</strong>
                    </p>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 1rem; border-top: 1px solid var(--border-light); margin-top: auto;">

                    <form action="{{ route('workspaces.select',$workspace) }}" method="POST" style="margin: 0;">
                        @csrf
                        <button class="secondary" type="submit" style="min-height: 34px; padding: 0.35rem 0.85rem; font-size: 0.8rem;">Vào làm việc</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 3rem 1.5rem;">
                <h3>Không tìm thấy không gian phù hợp</h3>
                <p class="muted">Hãy thử từ khóa khác hoặc tạo không gian mới để bắt đầu.</p>
                <div style="margin-top: 1rem;">
                    <a class="button" href="{{ route('workspaces.create') }}">Tạo không gian nhóm</a>
                </div>
            </div>
        @endforelse
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $workspaces->links() }}
    </div>
</section>
</x-layout>
