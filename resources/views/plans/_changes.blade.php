@php
    $fieldNames = ['position'=>'Thứ tự','title'=>'Tiêu đề','description'=>'Mô tả','task_type'=>'Loại','parent_ref'=>'Việc cha','parent_task_id'=>'Việc cha','priority'=>'Ưu tiên','estimate_minutes'=>'Ước lượng (phút)','assignee_id'=>'Người thực hiện','reviewer_id'=>'Người duyệt','sort_order'=>'Thứ tự trong nhóm'];
    $formatValue = static function ($field, $value) use ($formatted, $tree) {
        if ($value === null || $value === '') return '—';
        if ($formatted) return $value;
        if (str_ends_with($field, '_id')) return $tree['users'][$value] ?? 'Thành viên cũ';
        return in_array($field, ['task_type','priority'], true) ? \App\Support\UiLabels::text($value) : $value;
    };
@endphp
@foreach($fields as $key=>$change)
    <div class="plan-change">
        <b>{{ $fieldNames[$key] ?? $key }}</b>
        <span class="muted">{{ $formatValue($key,$change['before']) }}</span>
        <span aria-label="thành">→</span>
        <span>{{ $formatValue($key,$change['after']) }}</span>
    </div>
@endforeach
