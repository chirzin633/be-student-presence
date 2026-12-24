<?php

use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AttendanceCorrectionController;
use App\Http\Controllers\Api\AttendanceEventController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

// public routes
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');


// device only routes
Route::middleware(['auth:sanctum', 'ability:attendance:scan'])
    ->prefix('device')
    ->group(function () {
        Route::post('/attendance', [AttendanceController::class, 'store']);
    });


// authenticated dashboard routes
Route::middleware(['auth:sanctum', 'ability:dashboard:read'])->group(function () {

    // authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);

    // dashboard
    Route::prefix('dashboard')->group(function () {
        Route::get('/summary', [DashboardController::class, 'summary']);
    });

    // attendance correction
    Route::prefix('attendance-records')->group(function () {
        Route::get('/{attendanceRecord}/corrections', [AttendanceCorrectionController::class, 'index']);
        Route::post('/{attendanceRecord}/corrections', [AttendanceCorrectionController::class, 'store']);
    });

    // students
    Route::prefix('students')->group(function () {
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

    // attendance events
    Route::prefix('attendance-events')->group(function () {
        Route::get('/', [AttendanceEventController::class, 'index']);
        Route::post('/', [AttendanceEventController::class, 'store']);
    });

    // academic years
    Route::prefix('academic-years')->group(function () {
        Route::get('/', [AcademicYearController::class, 'index']);
        Route::get('/{academicYear}', [AcademicYearController::class, 'show']);

        // admin only
        Route::middleware('can:manage-academic-years')->group(function () {
            Route::post('/', [AcademicYearController::class, 'store']);
            Route::put('/{academicYear}', [AcademicYearController::class, 'update']);
            Route::patch('/{academicYear}/deactivate', [AcademicYearController::class, 'deactivate']);
        });
    });
});
