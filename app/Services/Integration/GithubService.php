<?php

namespace App\Services\Integration;

use App\Authorization\ProjectAccess;
use App\Models\GithubLog;
use App\Models\IntegrationConnection;
use App\Models\Project;
use App\Models\TaskActivity;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Per-project GitHub webhook: settings page, saved secret, delivery log and signed deliveries. */
class GithubService
{
    public function __construct(private ProjectAccess $projects) {}

    public function page(User $actor, Workspace $workspace, Project $project): array
    {
        $this->assert($actor, $workspace, $project, 'integration.view');

        return [
            'workspace' => $workspace,
            'project' => $project,
            'connection' => $project->githubConnection,
            'latestDelivery' => GithubLog::where('project_id', $project->id)->latest('received_at')->latest('id')->first(),
            'logs' => GithubLog::where('project_id', $project->id)->latest('received_at')->paginate(20),
            'canManage' => $this->projects->allows($actor, $project, 'integration.manage'),
        ];
    }

    /** The secret is stored encrypted and never shown again; enabling needs INTEGRATIONS_ENABLED and a secret. */
    public function save(User $actor, Workspace $workspace, Project $project, array $data): void
    {
        $this->assert($actor, $workspace, $project, 'integration.manage');
        DB::transaction(function () use ($actor, $workspace, $project, $data) {
            Workspace::lockForUpdate()->findOrFail($workspace->id);
            $project = $project->fresh();
            $connection = $project->githubConnection ?? new IntegrationConnection([
                'workspace_id' => $workspace->id,
                'user_id' => $actor->id,
                'provider' => 'github',
                'scopes' => ['webhook:push'],
            ]);
            $secrets = $connection->credentials_encrypted ?? [];
            if (! empty($data['webhook_secret'])) {
                $secrets['webhook_secret'] = $data['webhook_secret'];
            }
            if ($data['enabled'] && (! config('work_management.integrations_enabled') || empty($secrets['webhook_secret']))) {
                throw ValidationException::withMessages(['enabled' => 'Cần bật INTEGRATIONS_ENABLED và cấu hình secret trước.']);
            }
            $connection->fill([
                'account_ref' => $data['repository_id'],
                'user_id' => $actor->id,
                'credentials_encrypted' => $secrets,
                'status' => $data['enabled'] ? 'active' : 'disabled',
            ])->save();
            $project->update(['github_connection_id' => $connection->id]);
        }, 3);
    }

    public function receive(Project $project, string $raw, string $signature, string $delivery, string $event): void
    {
        abort_unless(config('work_management.integrations_enabled'), 503);
        abort_if(strlen($raw) > 262144, 413);
        $connection = $project->githubConnection;
        abort_unless($connection && $connection->status->value === 'active' && $connection->provider->value === 'github', 403);
        $owner = $connection->user;
        abort_unless($owner && $this->projects->allows($owner, $project, 'integration.manage'), 403);
        $secret = $connection->credentials_encrypted['webhook_secret'] ?? null;
        abort_unless($secret && hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $signature), 403);
        abort_unless(preg_match('/^[a-zA-Z0-9-]{1,100}$/D', $delivery) && in_array($event, ['push', 'ping'], true), 422);
        $input = json_decode($raw, true, 32);
        abort_unless(is_array($input) && isset($input['repository']['id']) && (string) $input['repository']['id'] === $connection->account_ref, 422);
        $commits = $input['commits'] ?? [];
        abort_unless(is_array($commits) && count($commits) <= 100, 422);
        DB::transaction(function () use ($project, $connection, $delivery, $event, $commits, $raw, $signature, $input) {
            Workspace::lockForUpdate()->findOrFail($project->workspace_id);
            $project = $project->fresh();
            $current = $project->githubConnection;
            abort_unless($current && $current->id === $connection->id && $current->status->value === 'active' && $current->user && $this->projects->allows($current->user, $project, 'integration.manage'), 403);
            $currentSecret = $current->credentials_encrypted['webhook_secret'] ?? '';
            abort_unless($currentSecret && hash_equals('sha256='.hash_hmac('sha256', $raw, $currentSecret), $signature) && $current->account_ref === (string) $input['repository']['id'], 403);
            if (GithubLog::where('project_id', $project->id)->where('integration_connection_id', $connection->id)->where('delivery_id', $delivery)->exists()) {
                return;
            }
            $safe = [];
            foreach ($commits as $commit) {
                if (! is_array($commit) || ! is_string($commit['message'] ?? null) || ! is_string($commit['id'] ?? null) || ! preg_match('/^[a-f0-9]{7,64}$/iD', $commit['id'] ?? '')) {
                    throw ValidationException::withMessages(['commits' => 'Commit không hợp lệ.']);
                }
                $safe[] = ['id' => $commit['id'], 'message' => mb_substr($commit['message'], 0, 2000)];
            }
            $log = GithubLog::create([
                'project_id' => $project->id,
                'integration_connection_id' => $connection->id,
                'delivery_id' => $delivery,
                'event_type' => $event,
                'repository_external_id' => $connection->account_ref,
                'summary' => $event.' · '.count($safe).' commit',
                'payload' => ['commits' => $safe],
                'status' => 'processed',
                'attempt_count' => 1,
                'received_at' => now(),
                'processed_at' => now(),
            ]);
            // Match only explicit [CODE] markers. Never change task state from a commit message.
            foreach ($safe as $commit) {
                preg_match_all('/\[([A-Z0-9][A-Z0-9_-]{0,39})\]/', $commit['message'], $matches);
                foreach (array_unique($matches[1]) as $code) {
                    $task = $project->tasks()->where('code', $code)->first();
                    if (! $task) {
                        continue;
                    }
                    TaskActivity::create([
                        'task_id' => $task->id,
                        'actor_id' => null,
                        'type' => 'HISTORY',
                        'source' => 'github',
                        'event_type' => 'github.commit',
                        'data' => [
                            'github_log_id' => $log->id,
                            'commit' => $commit['id'],
                            'message' => $commit['message'],
                        ],
                    ]);
                }
            }
        }, 3);
    }

    private function assert(User $actor, Workspace $workspace, Project $project, string $permission): void
    {
        abort_unless($project->workspace_id === $workspace->id, 404);
        abort_unless($this->projects->allows($actor, $project, $permission), 403);
    }
}
