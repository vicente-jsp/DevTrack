<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Auth Routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Protected Routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Projects
        Route::apiResource('projects', ProjectController::class);

        // Tasks inside a project + individual task routes
        Route::get('/projects/{project}/tasks', [TaskController::class, 'index']);
        Route::post('/projects/{project}/tasks', [TaskController::class, 'store']);
        Route::apiResource('tasks', TaskController::class)->only(['show', 'update', 'destroy']);

        // Comments
        Route::post('/tasks/{task}/comments', [CommentController::class, 'store']);

        // Helper endpoints for Vue dropdowns
        Route::get('/tags', fn () => response()->json(Tag::select('id', 'name', 'color')->get()));
        Route::get('/users', fn () => response()->json(User::select('id', 'name')->get()));
    });
});
