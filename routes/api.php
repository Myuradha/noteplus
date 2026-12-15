<?php

use App\Http\Controllers\Api\FolderController;
use App\Http\Controllers\Api\NoteController;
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
});