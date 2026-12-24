<?php

namespace App\Services\Notification;

use App\Authorization\ProjectAccess;
use App\Authorization\WorkspaceAccess;
use App\Mail\LinkMail;
use App\Models\Notification;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskWatcher;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Setting\SettingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function __construct(private SettingService $settings, private WorkspaceAccess $workspaces, private ProjectAccess $projects) {}

    public function taskEvent(TaskActivity $history, Task $task, User $actor, array $data): void
    {
        $event = $history->event_type;
        $ids = [];
        $title = '';
        $assigneeChanged = $event === 'task.updated' && array_key_exists('assignee_id', $data['after'] ?? []) && ($data['before']['assignee_id'] ?? null) !== $task->assignee_id;
        if ($event === 'task.created' || $assigneeChanged) {
            $ids = [$task->assignee_id];
            $title = 'Bạn được giao công việc';
        } elseif ($event === 'task.status_changed') {
            $ids = ($data['to'] ?? null) === 'REVIEW' ? [$task->reviewer_id] : [$task->assignee_id, $task->created_by];
            $title = ($data['to'] ?? null) === 'REVIEW' ? 'Công việc đang chờ bạn duyệt' : 'Trạng thái công việc đã thay đổi';
        } elseif ($event === 'task.comment_added') {
            $ids = [$task->assignee_id, $task->reviewer_id, $task->created_by];
            $title = 'Có bình luận mới';
        }
        $ids = array_merge($ids, TaskWatcher::where('task_id', $task->id)->pluck('user_id')->all(), $data['mentions'] ?? []);
        if ($title === '') {
            $title = 'Công việc bạn theo dõi có cập nhật';
        }
        foreach (array_unique(array_filter($ids)) as $id) {
            if ($id === $actor->id) {
                continue;
            }
            $recipient = User::find($id);
            if (! $recipient || $recipient->status->value !== 'active' || Gate::forUser($recipient)->denies('view', $task)) {
                continue;
            }
            $mentioned = in_array($id, $data['mentions'] ?? [], true);
            $this->direct(
                $recipient,
                $task->workspace,
                $task->project,
                $mentioned ? 'task.mentioned' : $event,
                $mentioned ? 'Bạn được nhắc tên trong bình luận' : $title,
                $task->code.' · '.$task->title,
                'activity:'.$history->id.':'.$id,
                $task,
            );
        }
    }

    /** Single exit for every notification: inbox row and/or queued email, following the recipient's settings. */
    public function direct(User $user, Workspace $workspace, ?Project $project, string $type, string $title, string $body, string $key, ?Task $task = null): void
    {
        if ($user->status->value !== 'active') {
            return;
        }
        $channels = $this->settings->values($user)['notifications'];
        if ($channels['in_app']) {
            $notification = Notification::firstOrCreate(['dedupe_key' => $key], [
                'recipient_id' => $user->id,
                'workspace_id' => $workspace->id,
                'project_id' => $project?->id,
                'task_id' => $task?->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'deliveries' => [
                    [
                        'channel' => 'in_app',
                        'status' => 'sent',
                        'attempts' => 1,
                        'sent_at' => now()->toIso8601String(),
                        'last_error' => null,
                    ],
                ],
            ]);
            if (! $notification->wasRecentlyCreated) {
                return;
            }
        }
        if ($channels['email']) {
            $url = match (true) {
                str_starts_with($type, 'calendar.') => route('workspaces.calendar.team', [$workspace, 'project_id' => $project?->id]),
                $task && $project => route('workspaces.projects.tasks.show', [$workspace, $project, $task]),
                $task !== null => route('workspaces.tasks.show', [$workspace, $task]),
                default => route('notifications.index'),
            };
            // Same database queue as reminders, so the mail job commits or rolls back with the business change.
            Mail::to($user->email)->queue(
                (new LinkMail($title, [$body, 'Không gian: '.$workspace->name], $url, 'Mở trong ứng dụng'))
                    ->onConnection('database')->onQueue('work-management-reminders')
            );
        }
    }

    /** Inbox page: filter = all|unread|read, optional event type. */
    public function inbox(User $user, array $filters)
    {
        $perPage = (int) ($filters['per_page'] ?? 10);

        return $this
            ->visible($user)
            ->when(($filters['filter'] ?? 'all') === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when(($filters['filter'] ?? 'all') === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->with(['workspace', 'project', 'task'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function visible(User $user): Builder
    {
        $spaces = $this->workspaces->visible($user);
        $projects = $spaces->flatMap(fn ($w) => $this->projects->visible($user, $w)->get());
        $taskProjects = $projects->filter(fn ($p) => $this->projects->allows($user, $p, 'task.view'))->pluck('id');
        $personal = $spaces->filter(fn ($w) => $w->kind->value === 'personal' && $w->owner_id === $user->id && $this->workspaces->allows($user, $w, 'task.view'))->pluck('id');

        return Notification::where('recipient_id', $user->id)
            ->where(fn ($q) => $q->whereNull('workspace_id')->orWhereIn('workspace_id', $spaces->pluck('id')))
            ->where(fn ($q) => $q->whereNull('project_id')->orWhereIn('project_id', $projects->pluck('id')))
            ->where(fn ($q) => $q->whereNull('task_id')->orWhereHas('task', fn ($t) => $t->whereIn('project_id', $taskProjects)->orWhere(fn ($t) => $t->whereNull('project_id')->whereIn('workspace_id', $personal))));
    }

    /** Marks one notification (or every visible unread one) and returns the stored row, or null for read-all. */
    public function read(User $user, ?string $id = null, bool $unread = false): ?Notification
    {
        return DB::transaction(function () use ($user, $id, $unread) {
            $query = $this->visible($user);
            if ($id) {
                $notification = $query->lockForUpdate()->findOrFail($id);
                $notification->update(['read_at' => $unread ? null : $notification->read_at ?? now()]);

                return $notification->fresh();
            }
            $query->whereNull('read_at')->update(['read_at' => now()]);

            return null;
        }, 3);
    }

    public function unreadCount(User $user): int
    {
        return $this->visible($user)->whereNull('read_at')->count();
    }
}
