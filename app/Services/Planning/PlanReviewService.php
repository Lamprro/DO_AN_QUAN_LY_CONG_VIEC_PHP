<?php

namespace App\Services\Planning;

use App\Authorization\PlanAccess;
use App\Models\CalendarEvent;
use App\Models\Plan;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Support\UiLabels;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PlanReviewService
{
    public function __construct(private PlanAccess $plans, private PlanService $planService) {}

    public function diff(Plan $plan): array
    {
        $parent = $plan->parent;
        $oldPayload = $parent?->data['payload'] ?? $parent?->data ?? [];
        $old = [
            'tasks' => $oldPayload['tasks'] ?? [],
            'dependencies' => $oldPayload['dependencies'] ?? [],
            'slots' => $oldPayload['slots'] ?? $oldPayload['events'] ?? [],
        ];
        $newPayload = $plan->data['payload'] ?? $plan->data ?? [];
        $new = [
            'tasks' => $newPayload['tasks'] ?? [],
            'dependencies' => $newPayload['dependencies'] ?? [],
            'slots' => $newPayload['slots'] ?? $newPayload['events'] ?? [],
        ];
        $map = $parent?->data['applied_task_ids'] ?? [];
        $key = fn ($taskRow) => ! empty($taskRow['task_id']) ? 'id:'.$taskRow['task_id'] : (isset($map[$taskRow['ref']]) ? 'id:'.$map[$taskRow['ref']] : 'ref:'.$taskRow['ref']);
        $oldTasks = [];
        $newTasks = [];
        foreach ($old['tasks'] as $taskRow) {
            $oldTasks[$key($taskRow)] = $taskRow;
        }
        foreach ($new['tasks'] as $taskRow) {
            $newTasks[$key($taskRow)] = $taskRow;
        }
        $rows = [];
        $oldPosition = [];
        foreach ($old['tasks'] as $position => $taskRow) {
            $oldPosition[$key($taskRow)] = $position;
        }
        $newPosition = array_flip(array_keys($newTasks));
        foreach ($newTasks as $id => $row) {
            $before = $oldTasks[$id] ?? null;
            $fields = [];
            foreach ([
                'title',
                'description',
                'task_type',
                'parent_ref',
                'priority',
                'estimate_minutes',
                'assignee_id',
                'reviewer_id',
                'sort_order',
            ] as $field) {
                if (($before[$field] ?? null) !== ($row[$field] ?? null)) {
                    $fields[$field] = ['before' => $before[$field] ?? null, 'after' => $row[$field] ?? null];
                }
            }
            if ($before && $oldPosition[$id] !== $newPosition[$id]) {
                $fields['position'] = ['before' => $oldPosition[$id] + 1, 'after' => $newPosition[$id] + 1];
            }
            $rows[] = [
                'ref' => $row['ref'],
                'title' => $row['title'],
                'kind' => ! $before ? 'added' : ($fields ? 'changed' : 'unchanged'),
                'fields' => $fields,
            ];
        }
        foreach ($oldTasks as $id => $row) {
            if (! isset($newTasks[$id])) {
                $rows[] = [
                    'ref' => $row['ref'],
                    'title' => $row['title'],
                    'kind' => 'omitted',
                    'fields' => [],
                ];
            }
        }

        return [
            'rows' => $rows,
            'dependencies_before' => $old['dependencies'],
            'dependencies_after' => $new['dependencies'],
            'slots_before' => $old['slots'],
            'slots_after' => $new['slots'],
        ];
    }

    public function preview(User $actor, Plan $plan): array
    {
        abort_unless($this->plans->allows($actor, $plan->workspace, $plan->project, 'plan.apply') && $this->plans->allows($actor, $plan->workspace, $plan->project, 'plan.approve'), 403);
        if ($plan->applied_at || ! in_array($plan->status->value, ['draft', 'proposed', 'approved'], true)) {
            return [
                'valid' => false,
                'errors' => ['Chỉ preview bản chưa áp dụng ở trạng thái nháp/chờ duyệt/đã duyệt.'],
                'tasks' => [],
                'events' => [],
                'replaced' => [],
            ];
        }
        // Exact domain apply simulation. All effects are database-only and MUST be rolled back.
        // No provider, filesystem write, external delivery or queued work is invoked by this path.
        $level = DB::transactionLevel();
        DB::beginTransaction();
        try {
            User::lockForUpdate()->findOrFail($actor->id);
            Workspace::lockForUpdate()->findOrFail($plan->workspace_id);
            $sim = Plan::lockForUpdate()->findOrFail($plan->id);
            if ($sim->applied_at || ! in_array($sim->status->value, ['draft', 'proposed', 'approved'], true)) {
                return [
                    'valid' => false,
                    'errors' => ['Trạng thái đã thay đổi; tải lại kế hoạch.'],
                    'tasks' => [],
                    'events' => [],
                    'replaced' => [],
                ];
            }
            $payload = $this->planService->payload($sim);
            $before = Task::where('workspace_id', $sim->workspace_id)->where('project_id', $sim->project_id)->get()->keyBy('id');
            $oldEvents = CalendarEvent::where('workspace_id', $sim->workspace_id)->where('project_id', $sim->project_id)->get()->keyBy('id');
            if ($sim->status->value !== 'approved') {
                $sim->update(['status' => 'approved']);
            }
            $this->planService->transition($actor, $sim, 'apply', 'approved');
            $sim = $sim->fresh();
            $map = $sim->data['applied_task_ids'] ?? [];
            $after = Task::where('workspace_id', $sim->workspace_id)->where('project_id', $sim->project_id)->with('assignee', 'reviewer')->get();
            $taskNames = $after->pluck('title', 'id')->all();
            $userNames = [];
            foreach ($after as $t) {
                if ($t->assignee) {
                    $userNames[$t->assignee_id] = $t->assignee->name;
                }
                if ($t->reviewer) {
                    $userNames[$t->reviewer_id] = $t->reviewer->name;
                }
            }
            foreach ($before as $t) {
                if ($t->assignee) {
                    $userNames[$t->assignee_id] = $t->assignee->name;
                }
                if ($t->reviewer) {
                    $userNames[$t->reviewer_id] = $t->reviewer->name;
                }
            }
            $human = function ($field, $value) use ($userNames, $taskNames) {
                if (in_array($field, ['assignee_id', 'reviewer_id'], true)) {
                    return $value ? $userNames[$value] ?? 'Không còn phù hợp' : 'Chưa phân công';
                }
                if ($field === 'parent_task_id') {
                    return $value ? $taskNames[$value] ?? 'Việc cha không còn phù hợp' : 'Không có';
                }

                return UiLabels::text($value ?? 'Chưa có');
            };
            $active = empty($sim->data['base_active_id']) ? null : Plan::where('workspace_id', $sim->workspace_id)->where('project_id', $sim->project_id)->find($sim->data['base_active_id']);
            $tasks = [];
            foreach ($payload['tasks'] as $row) {
                $task = Task::findOrFail($map[$row['ref']]);
                $old = $before->get($task->id);
                $changes = [];
                foreach ([
                    'title',
                    'description',
                    'task_type',
                    'parent_task_id',
                    'priority',
                    'estimate_minutes',
                    'assignee_id',
                    'reviewer_id',
                    'sort_order',
                ] as $field) {
                    if ($old?->getRawOriginal($field) !== $task->getRawOriginal($field)) {
                        $changes[$field] = [
                            'before' => $human($field, $old?->getRawOriginal($field)),
                            'after' => $human($field, $task->getRawOriginal($field)),
                        ];
                    }
                }
                $tasks[] = [
                    'ref' => $row['ref'],
                    'title' => $task->title,
                    'action' => $old ? 'update' : 'create',
                    'changes' => $changes,
                ];
            }
            $events = $sim
                ->calendarEvents()
                ->get()
                ->map(fn ($e) => [
                    'title' => $e->title,
                    'starts_at' => $e->starts_at->setTimezone($e->timezone)->format('d/m/Y H:i'),
                    'ends_at' => $e->ends_at->setTimezone($e->timezone)->format('d/m/Y H:i'),
                    'timezone' => $e->timezone,
                ])
                ->all();
            $replaced = [];
            foreach ($oldEvents as $id => $event) {
                if ($event->status->value !== 'cancelled' && CalendarEvent::find($id)?->status->value === 'cancelled') {
                    $replaced[] = ['title' => $event->title, 'starts_at' => $event->starts_at->format('Y-m-d H:i')];
                }
            }

            return [
                'valid' => true,
                'errors' => [],
                'tasks' => $tasks,
                'events' => $events,
                'replaced' => $replaced,
                'base_active_id' => $plan->data['base_active_id'] ?? null,
                'base_active_label' => $active ? $active->name.' · v'.$active->version_no : null,
            ];
        } catch (ValidationException $e) {
            return [
                'valid' => false,
                'errors' => array_merge(...array_values($e->errors())),
                'tasks' => [],
                'events' => [],
                'replaced' => [],
            ];
        } catch (AuthorizationException|ModelNotFoundException|HttpException $e) {
            if ($e instanceof HttpException && ! in_array($e->getStatusCode(), [403, 404], true)) {
                throw $e;
            }

            return [
                'valid' => false,
                'errors' => ['Phạm vi hoặc quyền áp dụng không còn hợp lệ.'],
                'tasks' => [],
                'events' => [],
                'replaced' => [],
            ];
        } finally {
            DB::rollBack($level);
        }
    }
}
