<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DevTrackApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_receive_token(): void
    {
        $user = User::factory()->create([
            'email' => 'tester@devtrack.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'tester@devtrack.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_user_can_create_task_and_log_activity(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Test Project',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/projects/{$project->id}/tasks", [
            'title' => 'Write PHPUnit tests',
            'priority' => 'high',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Write PHPUnit tests');

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'title' => 'Write PHPUnit tests',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'created',
        ]);
    }

    public function test_updating_task_status_records_jsonb_diff(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'name' => 'Audit Project']);
        $task = Task::create([
            'project_id' => $project->id,
            'title' => 'Audit me',
            'status' => 'todo',
        ]);

        Sanctum::actingAs($user);

        $response = $this->patchJson("/api/v1/tasks/{$task->id}", [
            'status' => 'in_progress',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.activity_logs.0.changes.status.old', 'todo')
            ->assertJsonPath('data.activity_logs.0.changes.status.new', 'in_progress');
    }

    public function test_search_uses_case_insensitive_ilike_filtering(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'name' => 'Search Project']);
        Task::create(['project_id' => $project->id, 'title' => 'Configure PostgreSQL Index']);
        Task::create(['project_id' => $project->id, 'title' => 'Style Login Button']);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/projects/{$project->id}/tasks?search=postgresql");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Configure PostgreSQL Index');
    }

    public function test_user_cannot_view_another_users_project(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $project = Project::create(['user_id' => $owner->id, 'name' => 'Private Project']);

        Sanctum::actingAs($stranger);

        $this->getJson("/api/v1/projects/{$project->id}")
            ->assertForbidden();
    }
}
