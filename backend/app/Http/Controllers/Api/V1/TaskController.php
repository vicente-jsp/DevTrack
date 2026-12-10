<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function index(Request $request, Project $project)
    {
        Gate::authorize('view', $project);

        $tasks = $project->tasks()
            ->with(['assignee', 'tags'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->priority, fn ($q, $priority) => $q->where('priority', $priority))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'ILIKE', "%{$search}%")
                        ->orWhere('description', 'ILIKE', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);

        return TaskResource::collection($tasks);
    }

    public function store(Request $request, Project $project)
    {
        Gate::authorize('update', $project);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:todo,in_progress,done'],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['exists:tags,id'],
        ]);

        $task = $project->tasks()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? 'todo',
            'priority' => $validated['priority'] ?? 'medium',
            'due_date' => $validated['due_date'] ?? null,
            'assignee_id' => $validated['assignee_id'] ?? $request->user()->id,
        ]);

        if (! empty($validated['tag_ids'])) {
            $task->tags()->sync($validated['tag_ids']);
        }

        ActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'created',
            'changes' => ['title' => $task->title],
        ]);

        return new TaskResource($task->load(['assignee', 'tags']));
    }

    public function show(Task $task)
    {
        Gate::authorize('view', $task->project);

        $task->load(['assignee', 'tags', 'comments.user', 'activityLogs.user']);

        return new TaskResource($task);
    }

    public function update(Request $request, Task $task)
    {
        Gate::authorize('update', $task->project);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:todo,in_progress,done'],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['exists:tags,id'],
        ]);

        // Track changes for JSONB audit log
        $trackedFields = ['title', 'status', 'priority', 'due_date', 'assignee_id'];
        $changes = [];

        foreach ($trackedFields as $field) {
            if (array_key_exists($field, $validated)) {
                $oldValue = ($field === 'due_date' && $task->due_date)
                    ? \Illuminate\Support\Carbon::parse($task->due_date)->format('Y-m-d')
                    : $task->{$field};

                if ($oldValue != $validated[$field]) {
                    $changes[$field] = [
                        'old' => $oldValue,
                        'new' => $validated[$field],
                    ];
                }
            }
        }

        $task->update($validated);

        if ($request->has('tag_ids')) {
            $task->tags()->sync($validated['tag_ids'] ?? []);
        }

        if (! empty($changes)) {
            ActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'action' => 'updated',
                'changes' => $changes,
            ]);
        }

        return new TaskResource(
            $task->fresh(['assignee', 'tags', 'comments.user', 'activityLogs.user'])
        );
    }

    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task->project);

        $task->delete();

        return response()->json(['message' => 'Task deleted.']);
    }
}
