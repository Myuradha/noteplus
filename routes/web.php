<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn() => view('workspace'))->name('workspace');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/settings', fn() => view('settings'))->name('settings');
    Route::get('/sprints', fn() => view('sprints.index'))->name('sprints.index');
    Route::get('/sprints/{id}', fn(int $id) => view('sprints.show', ['sprintId' => $id]))->name('sprints.show');
});

Route::middleware('admin')->group(function () {
    Route::get('/admin', fn() => view('admin.index'))->name('admin.index');
});