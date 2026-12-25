<?php

namespace App\Jobs;

use App\Services\Ai\AiRunService;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Exceptions\AiProviderUnavailable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessAiRun implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 45;

    public bool $failOnTimeout = true;

    public function __construct(public string $runId)
    {
        $this->onConnection('database')->onQueue(config('ai.queue'))->beforeCommit();
    }

    public function backoff(): array
    {
        return [5, 20];
    }

    public function handle(AiProvider $provider, AiRunService $service): void
    {
        $claimed = $service->begin($this->runId, $this->job?->uuid());
        if (! $claimed) {
            return;
        }
        [$run, $call] = $claimed;
        try {
            if (! config('work_management.ai_enabled')) {
                throw new AiProviderUnavailable('AI đang tắt; chưa gọi nhà cung cấp và chưa tạo nhận xét AI.');
            }
            $result = $provider->complete($run);
            $planning = in_array($run->operation->value, ['planning', 'replanning'], true);
            if (mb_strlen($result->text) > ($planning ? 120000 : 20000)) {
                throw new AiProviderUnavailable('Phản hồi AI quá dài. Hãy chia nhỏ yêu cầu.');
            }
            if (trim($result->text) === '' || $result->inputTokens < 0 || $result->outputTokens < 0) {
                throw new AiProviderUnavailable('Phản hồi AI trống hoặc số token không hợp lệ.');
            }
            $service->finish($run, $call, $result);
        } catch (AiProviderUnavailable $error) {
            // Terminal configuration/schema error: acknowledge the queue job, keep a clear domain error.
            $service->finish($run, $call, null, $error->getMessage());
        } catch (\Throwable) {
            $retry = $call->attempt_no < config('ai.max_attempts') && $this->attempts() < $this->tries;
            $service->finish($run, $call, null, 'Lỗi xử lý nhà cung cấp; không lưu nội dung lỗi có thể chứa thông tin bí mật.', $retry);
            throw new \RuntimeException('AI provider processing failed.');
        }
    }

    public function failed(?\Throwable $error): void
    {
        app(AiRunService::class)->abandoned($this->runId, $this->job?->uuid());
    }
}
