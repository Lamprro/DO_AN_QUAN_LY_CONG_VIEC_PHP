<section class="card"><h2>Ảnh hưởng hiện tại</h2><p>Mở công việc để kiểm tra hạn, trở ngại và việc tiền nhiệm. Cảnh báo này không tự dời lịch.</p>
@forelse($impact as $item)<p><a href="{{ $item['task']->project_id ? route('workspaces.projects.tasks.show', [$item['task']->workspace_id, $item['task']->project_id, $item['task']]) : route('workspaces.tasks.show', [$item['task']->workspace_id, $item['task']]) }}"><strong>{{ $item['task']->code }} — {{ $item['task']->title }}</strong></a>: {{ implode('; ',$item['reasons']) }}</p>
@empty<p>Không có cảnh báo trong phạm vi hiện tại.</p>
@endforelse</section>
