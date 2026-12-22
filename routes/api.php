<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');


// device only routes
Route::middleware(['auth:sanctum', 'ability:attendance:scan'])
    ->prefix('device')
    ->group(function () {
        Route::post('/attendance', [AttendanceController::class, 'store']);
    });


Route::middleware(['auth:sanctum', 'ability:dashboard:read'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
});

Route::middleware(['auth:sanctum', 'ability:dashboard:read'])
    ->prefix('dashboard')
    ->group(function () {
        Route::get('/summary', [DashboardController::class, 'summary']);
    });

Route::middleware(['auth:sanctum', 'ability:dashboard:read'])->prefix('students')->group(function () {
    Route::get('/', [StudentController::class, 'index']);
    Route::get('/{student}', [StudentController::class, 'show']);


    // Admin only
    Route::middleware('can:manage-students')->group(function () {
        Route::post('/', [StudentController::class, 'store']);
        Route::put('/{student}', [StudentController::class, 'update']);
        Route::patch('/{student}/deactivate', [StudentController::class, 'deactivate']);
        Route::patch('/{student}/reactivate', [StudentController::class, 'reactivate']);
    });
});
