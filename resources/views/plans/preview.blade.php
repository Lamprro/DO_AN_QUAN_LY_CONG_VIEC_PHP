<x-layout title="Xem trước áp dụng kế hoạch">
<div style="margin-bottom: 1rem;">
    <a href="{{ route('workspaces.plans.show',[$workspace,$plan]) }}" style="font-size: 0.875rem; font-weight: 600;">
        ‹ Quay lại chi tiết kế hoạch
    </a>
</div>

<section class="card" data-page="plan-preview" style="border-top: 4px solid var(--primary); padding: 1.5rem;">
    <div class="page-heading">
        <div>
            <p class="eyebrow">MÔ PHỎNG ÁP DỤNG · CHƯA GHI ĐÈ DỮ LIỆU THẬT</p>
            <h1 style="margin-bottom: 0.35rem;">{{ $plan->name }} · v{{ $plan->version_no }}</h1>
            <p class="muted" style="margin: 0;">
                Bạn đang xem trước kết quả mô phỏng áp dụng. Hệ thống đã chạy thử nghiệm toàn bộ logic trong transaction rollback, chưa có công việc, lịch trình hay thông báo nào bị ghi đè.
            </p>
        </div>
    </div>

    @if(!$preview['valid'])
        <div class="notice errors" role="alert" style="margin: 1.5rem 0;">
            <div>
                <h2>⚠️ Kế hoạch chưa thể áp dụng do các ràng buộc sau:</h2>
                <ul>
                    @foreach($preview['errors'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <p class="muted">Vui lòng kiểm tra lại quyền và dữ liệu nguồn; nếu nguồn đã thay đổi, hãy tạo một phiên bản kế hoạch mới để rà soát.</p>
        @if($canRevise)
            <a class="button" href="{{ route('workspaces.plans.create', [$workspace, 'project_id'=>$project?->id, 'base_id'=>$plan->id]) }}">Rà soát bằng phiên bản mới</a>
        @endif
        @include('plans._tree', ['treeTitle'=>'Cây công việc trong đề xuất chưa thể áp dụng'])
    @else
        <div class="notice success" style="margin: 1.5rem 0;">
            <span>✓</span>
            <div>Mô phỏng hợp lệ tại thời điểm kiểm tra! Khi áp dụng thật, hệ thống sẽ xác thực lại toàn bộ quyền, snapshot và lịch bận trong transaction an toàn.</div>
        </div>

        @if(!empty($preview['base_active_label']))
            <div style="background: var(--bg-subtle); padding: 0.85rem 1.15rem; border-radius: var(--radius-md); border: 1px solid var(--border-light); margin-bottom: 1.5rem;">
                Phiên bản đang áp dụng hiện tại sẽ được thay thế: <strong>{{ $preview['base_active_label'] }}</strong>
            </div>
        @endif

        @php($changes = collect($preview['tasks'])->countBy('action'))
        <p><strong>{{ $changes->get('create', 0) }} việc mới · {{ $changes->get('update', 0) }} việc cập nhật</strong>. Các việc ngoài danh sách được giữ nguyên.</p>
        @include('plans._tree', ['simulation'=>collect($preview['tasks'])->keyBy('ref')])

        <!-- Events / Slots Impact -->
        <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">📅 Khung giờ mới sẽ tạo trong Lịch</h2>
        <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
            @forelse($preview['events'] as $event)
                <div style="background: var(--bg-subtle); padding: 0.75rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-light); font-size: 0.875rem;">
                    <strong>{{ $event['title'] }}</strong> · <span style="font-family: var(--font-mono);">{{ $event['starts_at'] }} → {{ $event['ends_at'] }}</span> ({{ $event['timezone'] }})
                </div>
            @empty
                <p class="muted" style="font-style: italic;">Không có khung giờ mới nào được tạo.</p>
            @endforelse
        </div>

        <!-- Replaced Events -->
        <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">🔄 Lịch tương lai của bản active có thể được thay thế</h2>
        <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
            @forelse($preview['replaced'] as $event)
                <div style="background: var(--bg-subtle); padding: 0.75rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-light); font-size: 0.875rem;">
                    <strong>{{ $event['title'] }}</strong> · <span style="font-family: var(--font-mono);">{{ $event['starts_at'] }} UTC</span>
                </div>
            @empty
                <p class="muted" style="font-style: italic;">Không có khung lịch nào bị thay thế.</p>
            @endforelse
        </div>

        <p class="muted" style="font-size: 0.85rem; margin-bottom: 1.5rem;">
            ℹ️ Các công việc đã bắt đầu, các khung lịch đã qua và lịch có ghi nhận giờ thực tế đều được bảo toàn theo quy tắc.
        </p>

        @if($plan->status->value==='approved')
            <div style="padding-top: 1.25rem; border-top: 1px solid var(--border);">
                <form method="post" action="{{ route('workspaces.plans.action',[$workspace,$plan,'apply']) }}" data-form="plan-apply" data-confirm="Áp dụng thật phiên bản này vào task và lịch?">
                    @csrf
                    <input type="hidden" name="expected_status" value="approved">
                    <button type="submit" style="font-size: 1rem; padding: 0.75rem 1.75rem; background: var(--button-success, var(--success)) !important;">
                        🚀 Xác nhận áp dụng thật kế hoạch này
                    </button>
                </form>
            </div>
        @else
            <div class="notice warning">
                Đây là kết quả mô phỏng. Hãy quay lại để đề xuất (Propose) và phê duyệt (Approve) trước khi có thể áp dụng chính thức vào dự án.
            </div>
        @endif
    @endif
</section>
</x-layout>
