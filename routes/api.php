<?php

use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AttendanceCorrectionController;
use App\Http\Controllers\Api\AttendanceEventController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarcodeController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\StudentPlacementController;
use App\Http\Controllers\Api\TeacherAssignmentController;
use App\Http\Controllers\Api\UserController;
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

            // replace barcode
            Route::post('/{student}/replace-barcode', [BarcodeController::class, 'replace']);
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

    // teacher management (admin only)
    Route::middleware('can:manage-users')->prefix('users')->group(function () {
        Route::get('/teachers', [UserController::class, 'indexTeachers']);
        Route::post('/teachers', [UserController::class, 'storeTeacher']);
        Route::put('/{user}', [UserController::class, 'updateTeacher']);
        Route::patch('/{user}/deactivate', [UserController::class, 'deactivateTeacher']);
        Route::patch('/{user}/reactivate', [UserController::class, 'reactivateTeacher']);
        Route::patch('/{user}/reset-password', [UserController::class, 'resetPassword']);
    });

    // teacher assignments (admin only)
    Route::middleware('can:manage-users')->group(function () {
        Route::post('/teacher-assignments', [TeacherAssignmentController::class, 'assignTeaching']);
        Route::delete('/teacher-assignments', [TeacherAssignmentController::class, 'unassignTeaching']);
        Route::post('/homeroom-assignments', [TeacherAssignmentController::class, 'assignHomeroom']);
        Route::delete('/homeroom-assignments', [TeacherAssignmentController::class, 'unassignHomeroom']);
    });

    // student class placement
    Route::middleware('can:manage-students')->group(function () {
        Route::post('/student-placements', [StudentPlacementController::class, 'place']);
        Route::post('/students/{student}/transfer', [StudentPlacementController::class, 'transfer']);

        // Bulk promotion (two-step: preview then confirm)
        Route::post('/student-placements/bulk-promotion/preview', [StudentPlacementController::class, 'previewBulkPromotion']);
        Route::post('/student-placements/bulk-promotion/confirm', [StudentPlacementController::class, 'confirmBulkPromotion']);
    });

    // device management
    Route::middleware('can:manage-devices')->prefix('devices')->group(function () {
        Route::post('/', [DeviceController::class, 'register']);
        Route::get('/monitoring', [DeviceController::class, 'monitoring']);
        Route::get('/{device}/sync-history', [DeviceController::class, 'syncHistory']);
        Route::patch('/{device}/disable', [DeviceController::class, 'disable']);
    });

    // reports
    Route::prefix('reports')->group(function () {
        Route::get('/daily-recap', [ReportController::class, 'dailyRecap']);
        Route::get('/monthly-recap', [ReportController::class, 'monthlyRecap']);
        Route::get('/student/{studentId}', [ReportController::class, 'studentReport']);
        Route::get('/late', [ReportController::class, 'lateReport']);

        Route::get('/export/excel', [ReportController::class, 'exportExcel']);
        Route::get('/export/pdf', [ReportController::class, 'exportPdf']);
    });
});

// device sync data
Route::middleware(['auth:sanctum', 'ability:attendance:sync'])->prefix('device')->group(function () {
    Route::get('/sync-data', [DeviceController::class, 'syncData']);
});
