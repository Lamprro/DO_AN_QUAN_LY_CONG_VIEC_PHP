<?php

namespace App\Jobs;

use App\Services\Integration\GoogleCalendarService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Brings one event on Google in line with its current row; safe to run repeatedly and in any order. */
class SyncGoogleCalendar implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public string $userId, public string $eventId)
    {
        $this->onConnection('database')->onQueue('work-management-reminders')->beforeCommit();
    }

    public function handle(GoogleCalendarService $google): void
    {
        $google->push($this->userId, $this->eventId);
    }
}
