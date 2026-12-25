<?php

namespace App\Services\Ai\Providers;

use App\Models\AiRun;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Data\AiProviderResult;
use App\Services\Ai\Exceptions\AiProviderUnavailable;
use App\Services\Ai\PlanningContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gemini AI Provider implementation for Google Generative AI API.
 */
class GeminiAiProvider implements AiProvider
{
    public function complete(AiRun $run): AiProviderResult
    {
        $key = config('ai.key');
        if (! $key) {
            throw new AiProviderUnavailable('Chưa cấu hình API Key cho Gemini (AI_API_KEY).');
        }
        // Support model from run context if provided, fallback to config
        $model = $run->context_snapshot['model'] ?? config('ai.model', 'gemini-2.5-flash');
        if (! $model || $model === 'unconfigured') {
            $model = 'gemini-2.5-flash';
        }
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $systemInstruction = match ($run->operation->value) {
            'report' => 'Bạn là chuyên gia phân tích dữ liệu và tiến độ dự án. Hãy đưa ra nhận xét, đánh giá tiến độ và lời khuyên hữu ích bằng tiếng Việt dựa trên dữ liệu báo cáo được cung cấp. Trả về văn bản thuần ngắn gọn, súc tích, chuyên nghiệp.',
            'assistance' => 'Bạn là chuyên gia trợ lý kỹ thuật và quản lý công việc. Hãy phân tích vấn đề đang gặp phải (blocker) và đưa ra các bước gợi ý xử lý cụ thể bằng tiếng Việt.',
            default => PlanningContext::INSTRUCTIONS,
        };
        $planning = in_array($run->operation->value, ['planning', 'replanning'], true);
        $generation = ['temperature' => 0.4, 'maxOutputTokens' => 8192];
        $context = $run->context_snapshot;
        if ($planning) {
            // Apply the current contract even on retry of snapshots with the old placeholder schema.
            unset($context['plan_schema'], $context['request_digest'], $context['fingerprint']);
            $context['requester_id'] = $run->requested_by;
            $generation['responseMimeType'] = 'application/json';
            $generation['responseJsonSchema'] = PlanningContext::responseSchema();
            $generation['temperature'] = 0.2;
        }
        $userPrompt = $run->user_prompt ?? 'Hãy phân tích bối cảnh công việc và đưa ra phản hồi.';
        $contextJson = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $promptText = "BỐI CẢNH DỮ LIỆU:\n{$contextJson}\n\nYÊU CẦU NGƯỜI DÙNG:\n{$userPrompt}";
        try {
            // Key goes in a header: connection errors quote the URL and end up in the log.
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(config('ai.timeout_seconds', 45))
                ->post($url, [
                    'system_instruction' => ['parts' => [['text' => $systemInstruction]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $promptText]]]],
                    'generationConfig' => $generation,
                ]);
        } catch (\Throwable $e) {
            Log::error('Gemini API connection error: '.$e->getMessage());
            throw new \RuntimeException('Không thể kết nối đến máy chủ Gemini API.');
        }
        if (in_array($response->status(), [400, 401, 403, 404, 422], true)) {
            $errorBody = $response->json();
            $msg = $errorBody['error']['message'] ?? 'Gemini API từ chối yêu cầu.';
            Log::warning('Gemini API error: '.$msg);
            throw new AiProviderUnavailable('Gemini API từ chối yêu cầu: '.$msg);
        }
        if (! $response->successful()) {
            throw new \RuntimeException('Gemini API trả về lỗi HTTP: '.$response->status());
        }
        $data = $response->json();
        $candidate = $data['candidates'][0] ?? [];
        if ($planning && ($candidate['finishReason'] ?? '') === 'MAX_TOKENS') {
            throw new AiProviderUnavailable('Phản hồi kế hoạch bị cắt do giới hạn token. Hãy chia yêu cầu thành từng giai đoạn.');
        }
        $text = '';
        foreach ($candidate['content']['parts'] ?? [] as $part) {
            if (empty($part['thought']) && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }
        if (trim($text) === '') {
            throw new AiProviderUnavailable('Gemini API không trả về nội dung văn bản.');
        }
        // Clean markdown code blocks if present
        if ($planning) {
            $text = preg_replace('/^```(?:json)?\s*/i', '', trim($text));
            $text = preg_replace('/\s*```$/', '', $text);
        }
        $inputTokens = $data['usageMetadata']['promptTokenCount'] ?? null;
        $outputTokens = $data['usageMetadata']['candidatesTokenCount'] ?? null;

        return new AiProviderResult(trim($text), $inputTokens, $outputTokens);
    }
}
