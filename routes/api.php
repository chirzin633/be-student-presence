<?php

use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AttendanceCorrectionController;
use App\Http\Controllers\Api\AttendanceEventController;
use App\Http\Controllers\Api\AttendanceRecordController;
use App\Http\Controllers\Api\AttendanceSyncLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarcodeController;
use App\Http\Controllers\Api\ClassGroupController;
use App\Http\Controllers\Api\ConfigurationHistoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\GradeLevelController;
use App\Http\Controllers\Api\HomeroomDashboardController;
use App\Http\Controllers\Api\LoginActivityLogController;
use App\Http\Controllers\Api\MajorController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SchoolCalendarController;
use App\Http\Controllers\Api\SchoolSettingController;
use App\Http\Controllers\Api\StudentCardController;
use App\Http\Controllers\Api\StudentContactController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\StudentImportController;
use App\Http\Controllers\Api\StudentPlacementController;
use App\Http\Controllers\Api\TeacherAssignmentController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// public
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// device kiosk route
Route::prefix('device')->middleware('auth:sanctum')->group(function () {
    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->middleware('ability:attendance:scan');

    Route::get('/sync-data', [DeviceController::class, 'syncData'])
        ->middleware('ability:attendance:sync');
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
        Route::get('/', [AttendanceRecordController::class, 'index']);
        Route::post('/', [AttendanceRecordController::class, 'store']);
        Route::get('/{attendanceRecord}/corrections', [AttendanceCorrectionController::class, 'index']);
        Route::post('/{attendanceRecord}/corrections', [AttendanceCorrectionController::class, 'store']);
    });

    // attendance events
    Route::prefix('attendance-events')->group(function () {
        Route::get('/', [AttendanceEventController::class, 'index']);
        Route::post('/', [AttendanceEventController::class, 'store']);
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
            Route::post('/{student}/replace-barcode', [BarcodeController::class, 'replace']);
            Route::post('/{student}/transfer', [StudentPlacementController::class, 'transfer']);

            // student contacts
            Route::get('/{student}/contacts', [StudentContactController::class, 'index']);
            Route::get('/{student}/contacts/{contact}', [StudentContactController::class, 'show']);
            Route::post('/{student}/contacts', [StudentContactController::class, 'store']);
            Route::put('/{student}/contacts/{contact}', [StudentContactController::class, 'update']);
            Route::delete('/{student}/contacts/{contact}', [StudentContactController::class, 'destroy']);

            // excel import
            Route::get('/import/template', [StudentImportController::class, 'downloadTemplate']);
            Route::post('/import/preview', [StudentImportController::class, 'previewImport']);
            Route::post('/import/confirm', [StudentImportController::class, 'confirmImport']);

            // excel bulk update
            Route::get('/bulk-update/template', [StudentImportController::class, 'downloadBulkUpdateTemplate']);
            Route::post('/bulk-update/preview', [StudentImportController::class, 'previewBulkUpdate']);
            Route::post('/bulk-update/confirm', [StudentImportController::class, 'confirmBulkUpdate']);
        });
    });

    // student class placement & bulk promotion
    Route::middleware('can:manage-students')->group(function () {
        Route::post('/student-placements', [StudentPlacementController::class, 'place']);

        // bulk promotion (two-step: preview then confirm)
        Route::post('/student-placements/bulk-promotion/preview', [StudentPlacementController::class, 'previewBulkPromotion']);
        Route::post('/student-placements/bulk-promotion/confirm', [StudentPlacementController::class, 'confirmBulkPromotion']);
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

    // teacher management & assignments (admin only)
    Route::middleware('can:manage-users')->group(function () {
        Route::prefix('users')->group(function () {
            Route::get('/teachers', [UserController::class, 'indexTeachers']);
            Route::post('/teachers', [UserController::class, 'storeTeacher']);
            Route::put('/{user}', [UserController::class, 'updateTeacher']);
            Route::patch('/{user}/deactivate', [UserController::class, 'deactivateTeacher']);
            Route::patch('/{user}/reactivate', [UserController::class, 'reactivateTeacher']);
            Route::patch('/{user}/reset-password', [UserController::class, 'resetPassword']);
        });

        Route::post('/teacher-assignments', [TeacherAssignmentController::class, 'assignTeaching']);
        Route::delete('/teacher-assignments', [TeacherAssignmentController::class, 'unassignTeaching']);
        Route::post('/homeroom-assignments', [TeacherAssignmentController::class, 'assignHomeroom']);
        Route::delete('/homeroom-assignments', [TeacherAssignmentController::class, 'unassignHomeroom']);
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
        Route::get('/student/{studentId}', [ReportController::class, 'studentReport'])->whereNumber('studentId');
        Route::get('/late', [ReportController::class, 'lateReport']);
        Route::get('/export/excel', [ReportController::class, 'exportExcel']);
        Route::get('/export/pdf', [ReportController::class, 'exportPdf']);
    });

    // audit log
    Route::middleware('can:view-audit-logs')->prefix('audit')->group(function () {
        Route::get('/login-activity', [LoginActivityLogController::class, 'index']);
        Route::get('/configuration-history', [ConfigurationHistoryController::class, 'index']);
        Route::get('/sync-logs', [AttendanceSyncLogController::class, 'index']);
        Route::post('/sync-logs/{syncLog}/retry', [AttendanceSyncLogController::class, 'retry'])->middleware('can:manage-devices');
        Route::get('/activity-log', [ActivityLogController::class, 'index']);
    });

    // school calendar
    Route::prefix('school-calendar')->group(function () {
        Route::get('/', [SchoolCalendarController::class, 'index']);
        Route::get('/{schoolCalendar}', [SchoolCalendarController::class, 'show']);

        Route::middleware('can:manage-school-calendar')->group(function () {
            Route::post('/', [SchoolCalendarController::class, 'store']);
            Route::put('/{schoolCalendar}', [SchoolCalendarController::class, 'update']);
            Route::patch('/{schoolCalendar}/deactivate', [SchoolCalendarController::class, 'deactivate']);
        });
    });

    // school setting
    Route::prefix('school-settings')->group(function () {
        Route::get('/', [SchoolSettingController::class, 'show']);

        Route::middleware('can:manage-school-settings')->group(function () {
            Route::post('/', [SchoolSettingController::class, 'update']);
        });
    });

    // grade levels
    Route::prefix('grade-levels')->group(function () {
        Route::get('/', [GradeLevelController::class, 'index']);
        Route::get('/{gradeLevel}', [GradeLevelController::class, 'show']);

        Route::middleware('can:manage-grade-levels')->group(function () {
            Route::post('/', [GradeLevelController::class, 'store']);
            Route::put('/{gradeLevel}', [GradeLevelController::class, 'update']);
            Route::patch('/{gradeLevel}/deactivate', [GradeLevelController::class, 'deactivate']);
        });
    });

    // majors
    Route::prefix('majors')->group(function () {
        Route::get('/', [MajorController::class, 'index']);
        Route::get('/{major}', [MajorController::class, 'show']);

        Route::middleware('can:manage-majors')->group(function () {
            Route::post('/', [MajorController::class, 'store']);
            Route::put('/{major}', [MajorController::class, 'update']);
            Route::patch('/{major}/deactivate', [MajorController::class, 'deactivate']);
        });
    });

    // class group
    Route::prefix('classes')->group(function () {
        Route::get('/', [ClassGroupController::class, 'index']);
        Route::get('/{classGroup}', [ClassGroupController::class, 'show']);

        // Admin only
        Route::middleware('can:manage-classes')->group(function () {
            Route::post('/', [ClassGroupController::class, 'store']);
            Route::put('/{classGroup}', [ClassGroupController::class, 'update']);
            Route::patch('/{classGroup}/deactivate', [ClassGroupController::class, 'deactivate']);
        });
    });

    // student card printing
    Route::middleware('can:manage-students')->group(function () {
        Route::get('/students/{student}/card', [StudentCardController::class, 'individual']);
        Route::get('/students/cards/bulk', [StudentCardController::class, 'bulkByClass']);
        Route::get('/students/cards/all', [StudentCardController::class, 'allActive']);
    });

    // homeroom dashboard - teacher hanya bisa akses kelas yg jadi wali kelas
    Route::prefix('dashboard/homeroom/{classId}')
        ->whereNumber('classId')
        ->group(function () {
            Route::get('/summary', [HomeroomDashboardController::class, 'summary']);
            Route::get('/monthly-recap', [HomeroomDashboardController::class, 'monthlyRecap']);
            Route::get('/late-absent', [HomeroomDashboardController::class, 'lateAndAbsent']);
            Route::get('/early-dismissals', [HomeroomDashboardController::class, 'earlyDismissals']);
            Route::get('/incidents', [HomeroomDashboardController::class, 'incidents']);
        });
});
