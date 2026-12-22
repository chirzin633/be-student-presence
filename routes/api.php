<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use Illuminate\Support\Facades\Route;

// device only routes
Route::middleware(['auth:sanctum', 'ability:attendance:scan'])
    ->prefix('device')
    ->group(function () {
        Route::post('/attendance', [AttendanceController::class, 'store']);
    });


Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'ability:dashboard:read'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
});

Route::middleware(['auth:sanctum', 'ability:dashboard:read'])
    ->prefix('dashboard')
    ->group(function () {
        Route::get('/summary', [DashboardController::class, 'summary']);
    });
