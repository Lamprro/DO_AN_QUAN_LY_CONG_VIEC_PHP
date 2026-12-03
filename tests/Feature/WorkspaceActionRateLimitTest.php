<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkspaceActionRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_requests_do_not_consume_the_reminder_scan_allowance(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'demo1@example.test')->firstOrFail();
        $project = Project::where('name', 'Demo Work Management')->firstOrFail();
        $workspace = $project->workspace_id;
        $this->actingAs($user)->post(route('workspaces.ai-runs.store', $workspace), [
            'project_id' => $project->id,
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
            'user_prompt' => 'Summarize project progress',
            'idempotency_token' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('ai_runs', ['requested_by' => $user->id]);

        $scan = route('workspaces.reminders.scan', $workspace);
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->post($scan)->assertSessionHas('success');
        }
        $this->post($scan)->assertStatus(429);
    }
}

