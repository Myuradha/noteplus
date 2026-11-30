<?php

use App\Http\Controllers\Api\FolderController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Rute publik autentikasi API
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('/auth/forgot-password', [AuthController::class, 'sendResetLink']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

    // Seluruh rute di bawah ini wajib login (mengembalikan 401 jika tidak ada sesi)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Folders
        Route::get('/folders', [FolderController::class, 'index']);
        Route::post('/folders', [FolderController::class, 'store']);
        Route::patch('/folders/{id}', [FolderController::class, 'update']);
        Route::delete('/folders/{id}', [FolderController::class, 'destroy']);

        // Notes (letakkan rute statis /trash/empty sebelum /{id})
        Route::delete('/notes/trash/empty', [NoteController::class, 'emptyTrash']);
        Route::get('/notes', [NoteController::class, 'index']);
        Route::post('/notes', [NoteController::class, 'store']);
        Route::get('/notes/{id}', [NoteController::class, 'show']);
        Route::patch('/notes/{id}', [NoteController::class, 'update'])->middleware('throttle:note-autosave');
        Route::delete('/notes/{id}', [NoteController::class, 'destroy']);
        Route::post('/notes/{id}/restore', [NoteController::class, 'restore']);
        Route::delete('/notes/{id}/permanent', [NoteController::class, 'permanentDestroy']);
    });
});