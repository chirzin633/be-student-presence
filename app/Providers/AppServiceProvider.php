<?php

namespace App\Providers;

use App\Models\AttendanceDevice;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Models\User;
use App\Policies\AttendanceDevicePolicy;
use App\Policies\AttendanceEventPolicy;
use App\Policies\AttendanceRecordPolicy;
use App\Policies\StudentPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(AttendanceRecord::class, AttendanceRecordPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AttendanceDevice::class, AttendanceDevicePolicy::class);
        Gate::policy(AttendanceEvent::class, AttendanceEventPolicy::class);


        Gate::define('manage-students', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-academic-years', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-users', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-devices', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('view-audit-logs', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-school-calendar', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-school-settings', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-grade-levels', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-majors', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });

        Gate::define('manage-classes', function ($user) {
            return $user instanceof User && $user->isAdmin();
        });
    }
}
