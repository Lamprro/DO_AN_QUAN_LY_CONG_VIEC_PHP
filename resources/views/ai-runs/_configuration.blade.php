@php
    $gemini = config('ai.provider') === 'gemini';
    $aiConfigured = config('work_management.ai_enabled') && filled(config('ai.key'))
        && ($gemini || (str_starts_with((string) config('ai.endpoint'), 'https://') && config('ai.provider') !== 'unconfigured' && config('ai.model') !== 'unconfigured'));
@endphp
@if(!$aiConfigured || !isset($run))
    <p class="notice {{ $aiConfigured ? '' : 'warning' }}" data-ai-configured="{{ (int) $aiConfigured }}">
        {{ $aiConfigured ? 'AI đã được cấu hình. Không nhập khóa API vào nội dung yêu cầu.' : 'AI đang tắt hoặc thiếu cấu hình. Hãy kiểm tra cấu hình trước khi gửi yêu cầu.' }}
    </p>
@endif
