<x-layout title="Chi tiết kế hoạch">
<div style="margin-bottom: 1rem;">
    <a href="{{ route('workspaces.plans.index',[$workspace,'project_id'=>$project?->id]) }}" style="font-size: 0.875rem; font-weight: 600;">
        ‹ Danh sách kế hoạch
    </a>
</div>

<section class="card" data-page="plan-show" style="border-top: 4px solid var(--primary);">
    <div class="page-heading">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.4rem;">
                <span class="badge" style="font-family: var(--font-mono); font-weight: 800; background: var(--primary-light); color: var(--primary);">
                    Phiên bản v{{ $plan->version_no }}
                </span>
                <x-status :value="$plan->status" />
                <span class="badge {{ $plan->is_active ? 'badge-tone-success' : '' }}">
                    {{ $plan->is_active?'● Đang áp dụng':($plan->applied_at?'Đã áp dụng trước đó':'Chưa áp dụng') }}
                </span>
                <span class="badge">
                    Nguồn: {{ ($plan->data['source'] ?? '')==='ai'?'🤖 Đề xuất AI':'Lập trong ứng dụng' }}
                </span>
            </div>
            <h1 style="margin-bottom: 0.35rem;">{{ $plan->name }}</h1>
            <p class="muted" style="margin: 0; font-size: 0.85rem;">
                {{ $plan->reviewed_at ? 'Quyết định duyệt: '.$plan->reviewed_at->setTimezone($workspace->timezone)->format('d/m/Y H:i') : 'Chưa có quyết định duyệt chính thức' }} · Múi giờ: <strong>{{ $workspace->timezone }}</strong>
            </p>
        </div>
    </div>

    <div class="notice" style="margin: 1.25rem 0;">
        <span>ℹ️</span>
        <div><strong>Soạn nháp → Đề xuất → Duyệt → Áp dụng</strong><br>Chỉ khi áp dụng, hệ thống mới tạo việc mới và cập nhật việc chưa bắt đầu. Bỏ một dòng khỏi đề xuất vẫn giữ nguyên công việc và quan hệ phụ thuộc đã có.</div>
    </div>

    <div class="actions" style="margin-bottom: 1rem;">
        @if($canRevise)
            <a class="button" href="{{ route('workspaces.plans.create',[$workspace,'project_id'=>$project?->id,'base_id'=>$plan->id]) }}">
                📝 Sửa bằng phiên bản mới
            </a>
        @endif
        @if($canPreview && !$plan->applied_at)
            <a class="button secondary" href="{{ route('workspaces.plans.preview',[$workspace,$plan]) }}">
                👁️ Xem trước tác động áp dụng
            </a>
        @endif
    </div>

    @if(!empty($actions))
        <div class="actions review-actions" style="padding-top: 1rem; border-top: 1px solid var(--border);">
            @foreach($actions as $action=>$label)
                @if($action!=='apply')
                    <form method="post" action="{{ route('workspaces.plans.action',[$workspace,$plan,$action]) }}" data-form="plan-{{ $action }}" data-confirm="{{ $label }} phiên bản {{ $plan->version_no }}?" style="margin: 0; display: inline-flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        @csrf
                        <input type="hidden" name="expected_status" value="{{ $plan->status->value }}">
                        @if($action==='reject')
                            <input id="reject-reason" name="reason" required maxlength="4000" placeholder="Nhập lý do từ chối..." style="min-width: 200px; padding: 0.4rem 0.75rem; font-size: 0.85rem;">
                        @endif
                        <button type="submit" class="{{ $action==='reject'?'danger':'' }}">
                            {{ $label }}
                        </button>
                    </form>
                @endif
            @endforeach
        </div>
    @endif

    @if($plan->change_summary)
        <div style="background: var(--bg-subtle); padding: 0.85rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-light); margin-top: 1rem; font-size: 0.9rem;">
            <strong>Tóm tắt thay đổi:</strong> {{ $plan->change_summary }}
        </div>
    @endif
</section>

@include('plans._tree')
@if($parent)
<details class="card plan-comparison">
    <summary>So sánh với phiên bản v{{ $parent->version_no }}</summary>
    <p class="muted">Các việc bỏ khỏi đề xuất vẫn được giữ trong dự án.</p>
    @forelse(collect($diff['rows'])->where('kind', '!=', 'unchanged') as $row)
        <article>
            <strong>{{ $row['ref'] }} · {{ $row['title'] }}</strong>
            <span class="badge">{{ ['added'=>'Thêm vào đề xuất', 'changed'=>'Có thay đổi', 'omitted'=>'Bỏ khỏi đề xuất'][$row['kind']] }}</span>
            @if($row['kind']==='changed')
                @include('plans._changes', ['fields'=>$row['fields'], 'formatted'=>false])
            @endif
        </article>
    @empty
        <p>Danh sách công việc giữ nguyên.</p>
    @endforelse
    <!-- Dependencies & Slots Comparison -->
    @foreach(['dependencies'=>'Quan hệ phụ thuộc','slots'=>'Khung giờ dự kiến'] as $key=>$label)
        @continue($diff[$key.'_before'] === $diff[$key.'_after'])
        <h3 style="margin-top: 1.5rem; font-size: 1.1rem;">{{ $label }}</h3>
        <div class="comparison" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 1rem; margin: 0.75rem 0;">
            <div style="background: var(--bg-subtle); padding: 1rem 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-light);">
                <h4 style="margin: 0 0 0.5rem 0; font-size: 0.9rem; text-transform: uppercase; color: var(--text-muted);">Phiên bản trước</h4>
                @forelse($diff[$key.'_before'] as $r)
                    <p style="margin: 0.35rem 0; font-size: 0.85rem; font-family: var(--font-mono);">
                        {{ $key==='dependencies' ? $r['predecessor'].' → '.$r['successor'].' · chờ '.$r['lag_minutes'].' phút' : $r['task_ref'].' · '.$r['starts_at'].' → '.$r['ends_at'] }}
                    </p>
                @empty
                    <p class="muted" style="font-size: 0.8rem; font-style: italic; margin: 0;">Không có dữ liệu.</p>
                @endforelse
            </div>
            <div style="background: var(--bg-subtle); padding: 1rem 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-light);">
                <h4 style="margin: 0 0 0.5rem 0; font-size: 0.9rem; text-transform: uppercase; color: var(--text-muted);">Đề xuất này</h4>
                @forelse($diff[$key.'_after'] as $r)
                    <p style="margin: 0.35rem 0; font-size: 0.85rem; font-family: var(--font-mono); font-weight: 600;">
                        {{ $key==='dependencies' ? $r['predecessor'].' → '.$r['successor'].' · chờ '.$r['lag_minutes'].' phút' : $r['task_ref'].' · '.$r['starts_at'].' → '.$r['ends_at'] }}
                    </p>
                @empty
                    <p class="muted" style="font-size: 0.8rem; font-style: italic; margin: 0;">Chưa có.</p>
                @endforelse
            </div>
        </div>
    @endforeach
</details>
@endif

<!-- Local Auto-scheduling Feature -->
@if($canSchedule)
    <section class="card" style="border-top: 4px solid #8b5cf6;">
        <h2 style="font-size: 1.15rem; margin-bottom: 0.35rem;">Tự động xếp lịch</h2>
        <p class="muted" style="font-size: 0.85rem; margin-bottom: 1rem;">
            Tạo phiên bản mới theo giờ làm việc của bạn, tránh lịch bận và giữ thời gian chờ giữa các việc. Lịch thật chỉ thay đổi khi bạn áp dụng kế hoạch.
        </p>
        <form data-form="plan-schedule" method="post" action="{{ route('workspaces.plans.schedule',[$workspace,$plan]) }}">
            @csrf
            <div style="display: flex; gap: 0.75rem; align-items: flex-end; flex-wrap: wrap;">
                <div>
                    <label for="schedule-from">Ngày bắt đầu xếp lịch</label>
                    <input type="date" id="schedule-from" name="from" required value="{{ now($workspace->timezone)->format('Y-m-d') }}" style="max-width: 200px;">
                </div>
                <button type="submit" style="background: #8b5cf6 !important;">
                    Tạo phiên bản xếp lịch tự động
                </button>
            </div>
        </form>
    </section>
@endif

@if(!isset($plan->data['payload']))<p class="notice warning">Bản dữ liệu cũ hoặc fixture chưa có payload chuẩn. Bạn có thể xem dữ liệu tham khảo; hãy tạo kế hoạch mới để áp dụng. Xem trước không xác nhận bản này hợp lệ.</p>@endif
<!-- Advanced JSON Payload Details -->
<details class="card">
    <summary style="font-weight: 700; cursor: pointer;">Dữ liệu JSON Payload chi tiết (Schema V1)</summary>
    <pre style="margin-top: 1rem; padding: 1rem; background: var(--bg-subtle); border-radius: var(--radius-sm); font-family: var(--font-mono); font-size: 0.8rem; overflow: auto; max-height: 400px;">{{ json_encode($plan->data['payload'] ?? $plan->data ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
</details>

@include('plans._impact')
</x-layout>
