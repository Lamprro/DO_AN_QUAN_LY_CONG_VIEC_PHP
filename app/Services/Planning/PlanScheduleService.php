<?php

namespace App\Services\Planning;

use App\Authorization\PlanAccess;
use App\Models\CalendarEvent;
use App\Models\Plan;
use App\Models\User;
use App\Services\TimeTracking\TimeTrackingService;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class PlanScheduleService
{
    public function __construct(private PlanAccess $plans, private PlanService $planService, private TimeTrackingService $time) {}

    public function suggest(User $actor, Plan $base, string $from): Plan
    {
        abort_unless($this->plans->allows($actor, $base->workspace, $base->project, 'plan.update'), 403);
        $payload = $this->planService->basePayload($base);
        $payload['slots'] = [];
        $zone = $base->workspace->timezone;
        $hours = $this->time->workHoursValues($actor, $zone);
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $from, $zone);
        if ($start->lt(CarbonImmutable::now($zone)->startOfDay())) {
            throw ValidationException::withMessages(['from' => 'Chọn hôm nay hoặc ngày tương lai.']);
        }
        $busy = CalendarEvent::where('user_id', $actor->id)
            ->where('is_busy', true)
            ->where('status', '!=', 'cancelled')
            ->where('ends_at', '>', $start->utc())
            ->where('starts_at', '<', $start->addDays(93)->utc())
            ->with('task:id,status')
            ->get();
        // Applying the new version replaces these future slots (PlanService::transition), so they are free time.
        $activeId = Plan::where('plan_group_id', $base->plan_group_id)->where('is_active', true)->value('id');
        $busy = $busy->reject(fn ($e) => $activeId && $e->plan_id === $activeId && $e->status->value === 'planned' && $e->starts_at->isFuture() && $e->task?->status->value === 'TODO');
        $pending = array_column($payload['tasks'], null, 'ref');
        $finish = [];
        $tasks = $pending;
        while ($pending) {
            $progress = false;
            foreach ($pending as $ref => $row) {
                $earliest = $start;
                foreach ($payload['dependencies'] as $edge) {
                    if ($edge['successor'] === $ref) {
                        if (! isset($finish[$edge['predecessor']])) {
                            continue 2;
                        }
                        $earliest = $earliest->max($finish[$edge['predecessor']]->addMinutes($edge['lag_minutes']));
                    }
                }
                // A task with subtasks is finished by them; only the subtasks take calendar time.
                $children = array_keys(array_filter($tasks, fn ($task) => ($task['parent_ref'] ?? null) === $ref));
                foreach ($children as $child) {
                    if (! isset($finish[$child])) {
                        continue 2;
                    }
                    $earliest = $earliest->max($finish[$child]);
                }
                if ($row['task_type'] !== 'WORK' || $children) {
                    $finish[$ref] = $earliest;
                    unset($pending[$ref]);
                    $progress = true;

                    continue;
                }
                if (($row['assignee_id'] ?? null) !== $actor->id || empty($row['estimate_minutes'])) {
                    throw ValidationException::withMessages(['plan' => 'Xếp lịch tự động chỉ nhận WORK giao cho bạn, có ước lượng lớn hơn 0.']);
                }
                $remaining = (int) $row['estimate_minutes'];
                $last = $earliest;
                for ($day = $start->setTimezone($hours['timezone'])->startOfDay(); $remaining > 0 && $day->lt($start->addDays(93)); $day = $day->addDay()) {
                    if (! in_array($day->dayOfWeekIso, $hours['weekdays'], true)) {
                        continue;
                    }
                    foreach ($hours['windows'] as $window) {
                        try {
                            $cursor = LocalTime::parse($day->format('Y-m-d').'T'.$window['start'], $hours['timezone'], false)->setTimezone($hours['timezone']);
                            $end = LocalTime::parse($day->format('Y-m-d').'T'.$window['end'], $hours['timezone'], false)->setTimezone($hours['timezone']);
                        } catch (ValidationException) {
                            continue;
                        }
                        while ($remaining > 0 && $cursor->lt($end)) {
                            $size = min((int) $hours['slot_minutes'], $remaining);
                            $next = $cursor->addMinutes($size);
                            if ($next->gt($end)) {
                                break;
                            }
                            if ($cursor->gte($earliest) && $cursor->gte(CarbonImmutable::now($zone))) {
                                $conflict = $busy->contains(fn ($e) => $e->starts_at->lt($next->utc()) && $e->ends_at->gt($cursor->utc()));
                                foreach ($payload['slots'] as $slot) {
                                    if ($slot['starts_at'] < $next->setTimezone($zone)->format('Y-m-d\TH:i') && $slot['ends_at'] > $cursor->setTimezone($zone)->format('Y-m-d\TH:i')) {
                                        $conflict = true;
                                    }
                                }
                                if (! $conflict) {
                                    try {
                                        LocalTime::parse($cursor->setTimezone($zone)->format('Y-m-d\TH:i'), $zone, false);
                                        LocalTime::parse($next->setTimezone($zone)->format('Y-m-d\TH:i'), $zone, false);
                                    } catch (ValidationException) {
                                        $cursor = $next;

                                        continue;
                                    }
                                    $payload['slots'][] = [
                                        'task_ref' => $ref,
                                        'starts_at' => $cursor->setTimezone($zone)->format('Y-m-d\TH:i'),
                                        'ends_at' => $next->setTimezone($zone)->format('Y-m-d\TH:i'),
                                    ];
                                    $remaining -= $size;
                                    $last = $next;
                                }
                            }
                            $cursor = $next;
                            if (count($payload['slots']) > 300) {
                                throw ValidationException::withMessages(['plan' => 'Đề xuất vượt 300 khung giờ; chia nhỏ kế hoạch.']);
                            }
                        }
                    }
                }
                if ($remaining > 0) {
                    throw ValidationException::withMessages(['plan' => 'Không đủ thời gian trống trong 93 ngày.']);
                }
                $finish[$ref] = $last;
                unset($pending[$ref]);
                $progress = true;
            }
            if (! $progress) {
                throw ValidationException::withMessages(['plan' => 'Không thể xếp dependency.']);
            }
        }
        $payload['tasks'] = array_values($tasks);

        return $this->planService->create($actor, $base->workspace, $base->project, $base->name.' — xếp lịch', $payload, $base);
    }
}
