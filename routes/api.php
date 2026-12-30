<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\FolderController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SprintController;
use App\Http\Controllers\Api\SprintItemController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {
    // Folders
    Route::get('/folders', [FolderController::class, 'index']);
    Route::post('/folders', [FolderController::class, 'store']);
    Route::delete('/folders/{id}', [FolderController::class, 'destroy']);

    // Notes Dasar
    Route::get('/notes', [NoteController::class, 'index']);
    Route::post('/notes', [NoteController::class, 'store']);
    Route::get('/notes/{id}', [NoteController::class, 'show']);
    Route::patch('/notes/{id}', [NoteController::class, 'update']);
    Route::delete('/notes/{id}', [NoteController::class, 'destroy']);

    // Notes Lanjutan (Pin & Trash)
    Route::patch('/notes/{id}/pin', [NoteController::class, 'togglePin']);
    Route::post('/notes/{id}/restore', [NoteController::class, 'restore']);
    Route::delete('/notes/{id}/permanent', [NoteController::class, 'permanentDestroy']);
    Route::delete('/trash/empty', [NoteController::class, 'emptyTrash']);

    // Arsip, Note Linking & Ekspor
    Route::patch('/notes/{id}/archive', [NoteController::class, 'toggleArchive']);
    Route::post('/notes/{id}/sprints', [NoteController::class, 'linkSprint']);
    Route::delete('/notes/{id}/sprints/{sprintId}', [NoteController::class, 'unlinkSprint']);
    Route::get('/notes/{id}/export/{format}', [NoteController::class, 'export']);

    // Multi-Sprint & Sprint Items
    Route::get('/sprints', [SprintController::class, 'index']);
    Route::post('/sprints', [SprintController::class, 'store']);
    Route::get('/sprints/{id}', [SprintController::class, 'show']);
    Route::patch('/sprints/{id}', [SprintController::class, 'update']);
    Route::delete('/sprints/{id}', [SprintController::class, 'destroy']);
    Route::post('/sprints/{id}/close', [SprintController::class, 'close']);

    Route::post('/sprints/{sprintId}/items', [SprintItemController::class, 'store']);
    Route::patch('/sprint-items/{itemId}', [SprintItemController::class, 'update']);
    Route::post('/sprints/{sprintId}/items/reorder', [SprintItemController::class, 'reorder']);
    Route::delete('/sprint-items/{itemId}', [SprintItemController::class, 'destroy']);

    // Settings
    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile']);
    Route::patch('/settings/password', [SettingsController::class, 'updatePassword']);
    Route::patch('/settings/theme', [SettingsController::class, 'updateTheme']);
    Route::delete('/settings/account', [SettingsController::class, 'destroyAccount']);

    // Admin Panel
    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::patch('/users/{id}/toggle-active', [AdminController::class, 'toggleActive']);
        Route::delete('/users/{id}', [AdminController::class, 'destroyUser']);
        Route::post('/purge-trash', [AdminController::class, 'purgeTrash']);
    });
});