<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demoUser = User::create([
            'name' => 'Demo Developer',
            'email' => 'demo@devtrack.test',
            'password' => Hash::make('password'),
        ]);

        $teammate = User::create([
            'name' => 'Alex Rivera',
            'email' => 'alex@devtrack.test',
            'password' => Hash::make('password'),
        ]);

        $bugTag = Tag::create(['name' => 'Bug', 'color' => 'error']);
        $featureTag = Tag::create(['name' => 'Feature', 'color' => 'primary']);
        $dbTag = Tag::create(['name' => 'Database', 'color' => 'warning']);

        $project = Project::create([
            'user_id' => $demoUser->id,
            'name' => 'DevTrack MVP',
            'description' => 'Core issue tracking platform built with Laravel, Vue 3, and PostgreSQL.',
        ]);

        $task1 = Task::create([
            'project_id' => $project->id,
            'assignee_id' => $demoUser->id,
            'title' => 'Set up Laravel Sanctum Authentication',
            'description' => 'Implement register, login, logout, and protected API routes.',
            'status' => 'done',
            'priority' => 'high',
            'due_date' => now()->addDays(2),
        ]);
        $task1->tags()->attach([$featureTag->id]);

        $task2 = Task::create([
            'project_id' => $project->id,
            'assignee_id' => $teammate->id,
            'title' => 'Add JSONB Activity Audit Log',
            'description' => 'Track status and priority changes inside PostgreSQL.',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => now()->addDays(4),
        ]);
        $task2->tags()->attach([$featureTag->id, $dbTag->id]);

        $task3 = Task::create([
            'project_id' => $project->id,
            'assignee_id' => $demoUser->id,
            'title' => 'Fix case-sensitive task search',
            'description' => 'Switch LIKE query to PostgreSQL ILIKE.',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => now()->addDays(7),
        ]);
        $task3->tags()->attach([$bugTag->id, $dbTag->id]);

        Comment::create([
            'task_id' => $task2->id,
            'user_id' => $demoUser->id,
            'body' => 'Make sure we cast the changes column to array in the ActivityLog model.',
        ]);

        ActivityLog::create([
            'task_id' => $task2->id,
            'user_id' => $teammate->id,
            'action' => 'status_updated',
            'changes' => [
                'status' => ['old' => 'todo', 'new' => 'in_progress'],
            ],
        ]);
    }

}
