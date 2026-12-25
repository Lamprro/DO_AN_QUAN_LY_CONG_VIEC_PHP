<?php

namespace App\View\Composers;

use App\Authorization\CalendarAccess;
use App\Authorization\PlanAccess;
use App\Authorization\ProjectAccess;
use App\Authorization\ReportAccess;
use App\Authorization\TaskAccess;
use App\Authorization\WorkspaceAccess;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\Workspace;
use App\Services\Notification\NotificationService;
use App\Services\Setting\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Data every page of the main layout needs: navigation, preferences, unread count. */
class LayoutComposer
{
    public function __construct(
        private Request $request,
        private WorkspaceAccess $access,
        private ProjectAccess $projects,
        private TaskAccess $tasks,
        private PlanAccess $plans,
        private CalendarAccess $calendars,
        private ReportAccess $reports,
        private SettingService $settings,
        private NotificationService $notifications,
    ) {}

    public function compose(View $view): void
    {
        $user = $this->request->user();
        $view->with('shell', $this->shell());
        $view->with('preferences', $user ? $this->settings->values($user) : config('work_management.settings_defaults'));
        $view->with('unreadNotifications', $user ? $this->notifications->unreadCount($user) : 0);
        $view->with('recentNotifications', $user ? $this->notifications->inbox($user, ['filter' => 'all', 'per_page' => 10]) : collect());
    }

    /** Navigation menu, breadcrumbs and running timer. */
    private function shell(): array
    {
        $request = $this->request;
        $actor = $request->user();
        $shell = ['workspaces' => collect(), 'workspace' => null, 'project' => null, 'menu' => [], 'breadcrumbs' => [], 'timer' => null, 'timerTaskVisible' => false];
        if (! $actor) {
            return $shell;
        }
        $access = $this->access;
        $projects = $this->projects;
        $shell['workspaces'] = $access->visible($actor);
        $workspace = $request->route('workspace');
        if (! $workspace instanceof Workspace || ! $access->allows($actor, $workspace, 'workspace.view')) {
            $workspace = null;
        }
        $project = $request->route('project') ?? $request->attributes->get('scope_project');
        if (! $project instanceof Project && $workspace) {
            $plan = $request->route('plan');
            $query = $request->query('project_id');
            if ($plan instanceof Plan && $plan->workspace_id === $workspace->id) {
                $project = $plan->project;
            } elseif (is_string($query) && Str::isUuid($query)) {
                $project = $workspace->projects()->find($query);
            }
        }
        if (! $project instanceof Project || ! $workspace || $project->workspace_id !== $workspace->id || ! $projects->allows($actor, $project, 'project.view')) {
            $project = null;
        }
        $shell['workspace'] = $workspace;
        $shell['project'] = $project;
        $shell['backLink'] = null;
        $shell['quickCreateUrl'] = null;
        if ($workspace && $this->tasks->projectWritable($project)
            && $this->tasks->scope($actor, $workspace, $project, 'task.create')
            && ! $request->routeIs('*.tasks.index', '*.tasks.create', 'workspaces.projects.show')) {
            $shell['quickCreateUrl'] = $project
                ? route('workspaces.projects.tasks.create', [$workspace, $project])
                : route('workspaces.tasks.create', $workspace);
        }
        $menu = [];
        $currentRoute = $request->route()?->getName() ?? '';
        $add = function ($label, $route, $params = []) use (&$menu, $currentRoute, $project, $workspace) {
            $prefix = Str::beforeLast($route, '.');
            $score = $currentRoute === $route ? 1000 + strlen($route)
                : (str_ends_with($route, '.index') && str_starts_with($currentRoute, $prefix.'.') ? strlen($prefix) : 0);
            $group = match (true) {
                ! str_starts_with($route, 'workspaces.') || in_array($route, ['workspaces.index', 'workspaces.operations', 'workspaces.reminders'], true) => 'Cá nhân',
                in_array($route, ['workspaces.show', 'workspaces.projects.index', 'workspaces.members.index', 'workspaces.roles.index'], true) => 'Không gian làm việc',
                default => $project ? 'Dự án hiện tại' : ($workspace?->kind->value === 'personal' ? 'Công việc cá nhân' : 'Không gian làm việc'),
            };
            $menu[] = ['label' => $label, 'url' => route($route, $params), 'active' => false, 'group' => $group, 'score' => $score];
        };
        if (! $workspace) {
            $add('Không gian làm việc', 'workspaces.index');
            $add('Giờ thực tế của tôi', 'timers.index');
            $add('Thông báo', 'notifications.index');
            $add('Giờ làm việc', 'work-hours.edit');
        }
        $crumb = [['label' => 'Workspace', 'url' => route('workspaces.index')]];
        if ($workspace) {
            $crumb[] = ['label' => $workspace->name, 'url' => route('workspaces.show', $workspace)];
            if ($access->allows($actor, $workspace, 'workspace.view_operations')) {
                $add('Vận hành của tôi', 'workspaces.operations', $workspace);
            }
            $add('Nhắc việc của tôi', 'workspaces.reminders', $workspace);
            if ($project) {
                $parent = $project->parent_project_id
                    ? $projects->visible($actor, $workspace)->find($project->parent_project_id)
                    : null;
                $shell['backLink'] = $parent
                    ? ['label' => 'Về dự án cha', 'url' => route('workspaces.projects.show', [$workspace, $parent])]
                    : ['label' => 'Về danh sách dự án', 'url' => route('workspaces.projects.index', $workspace)];
                $crumb[] = ['label' => 'Dự án', 'url' => route('workspaces.projects.index', $workspace)];
                if ($parent) {
                    $crumb[] = ['label' => $parent->name, 'url' => $shell['backLink']['url']];
                }
                $crumb[] = ['label' => $project->name, 'url' => route('workspaces.projects.show', [$workspace, $project])];
                $add('Tổng quan dự án', 'workspaces.projects.show', [$workspace, $project]);
            } else {
                $shell['backLink'] = $request->routeIs('workspaces.projects.index')
                    ? ['label' => 'Về tổng quan workspace', 'url' => route('workspaces.show', $workspace)]
                    : ['label' => 'Về quản lý workspace', 'url' => route('workspaces.index')];
                $add('Tổng quan không gian', 'workspaces.show', $workspace);
                $add('Dự án', 'workspaces.projects.index', $workspace);
                if ($access->allows($actor, $workspace, 'workspace.manage_members')) {
                    $add('Thành viên không gian', 'workspaces.members.index', $workspace);
                }
                if ($access->allows($actor, $workspace, 'workspace.manage_roles')) {
                    $add('Vai trò', 'workspaces.roles.index', $workspace);
                }
            }
            if ($project || $workspace->kind->value === 'personal') {
                $params = $project ? [$workspace, $project] : [$workspace];
                $prefix = $project ? 'workspaces.projects.tasks' : 'workspaces.tasks';
                if ($this->tasks->scope($actor, $workspace, $project, 'task.view')) {
                    $add('Công việc', $prefix.'.index', $params);
                    $add('Mẫu / công việc lặp', 'workspaces.templates.index', [$workspace, 'project_id' => $project?->id]);
                }
                $scope = [$workspace, 'project_id' => $project?->id];
                if ($this->plans->allows($actor, $workspace, $project)) {
                    $add('Kế hoạch', 'workspaces.plans.index', $scope);
                }
                if ($this->calendars->scope($actor, $workspace, $project, 'calendar.view')) {
                    $add('Lịch', 'workspaces.calendar.index', $scope);
                    if ($project) {
                        $add('Timeline', 'workspaces.projects.timeline', [$workspace, $project]);
                    }
                }
                if ($this->reports->scope($actor, $workspace, $project)) {
                    $add('Dashboard / báo cáo', 'workspaces.dashboard', $scope);
                }
                if ($project && $projects->allows($actor, $project, 'project.manage_members')) {
                    $add('Thành viên dự án', 'workspaces.projects.members.index', [$workspace, $project]);
                }
                if ($project && $projects->allows($actor, $project, 'integration.view')) {
                    $add('Nhật ký GitHub', 'workspaces.projects.github.show', [$workspace, $project]);
                }
            } elseif ($this->reports->scope($actor, $workspace, null)) {
                $add('Dashboard workspace', 'workspaces.dashboard', $workspace);
            }
        }
        $bestScore = max(array_column($menu, 'score'));
        foreach ($menu as &$item) {
            $item['active'] = $bestScore > 0 && $item['score'] === $bestScore;
        }
        unset($item);
        $task = $request->route('task');
        if ($task instanceof Task && $actor->can('view', $task)) {
            $crumb[] = ['label' => 'Công việc', 'url' => route($project ? 'workspaces.projects.tasks.index' : 'workspaces.tasks.index', $project ? [$workspace, $project] : [$workspace])];
            $crumb[] = ['label' => $task->code, 'url' => null];
        }
        $plan = $request->route('plan');
        if ($plan instanceof Plan && $workspace && $this->plans->allows($actor, $workspace, $project)) {
            $crumb[] = ['label' => $plan->name.' · v'.$plan->version_no, 'url' => null];
        }
        $timer = TimeEntry::where('user_id', $actor->id)->whereNull('ended_at')->with('task')->first();
        $shell['timer'] = $timer;
        $shell['timerTaskVisible'] = $timer && $actor->can('view', $timer->task);

        return array_replace($shell, ['menu' => $menu, 'breadcrumbs' => $crumb]);
    }
}
