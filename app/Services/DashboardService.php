<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    // Ambil statistik absensi hari ini.

    public function getTodaySummary(User $user)
    {
        $today = Carbon::now()->setTimezone('Asia/Jakarta')->toDateString();

        // base query for record today
        $query = AttendanceRecord::onDate($today);

        if ($user->isTeacher()) {
            $assignedClassIds = $user->teachingAssignments()
                ->active()
                ->pluck('class_id')
                ->toArray();

            // jika teacher tidak punya kelas aktif, return kosong
            if (empty($assignedClassIds)) {
                return $this->emptySummary();
            }

            $query->whereIn('class_id', $assignedClassIds);
        }

        // hitung statistik dalam satu query aggregation
        $stats = $query->selectRaw("
            COUNT(*) as total_records,
            SUM(CASE WHEN attendance_status = 'present' AND arrival_status = 'on_time' THEN 1 ELSE 0 END) as on_time_count,
            SUM(CASE WHEN attendance_status = 'present' AND arrival_status = 'late' THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN attendance_status = 'sick' THEN 1 ELSE 0 END) as sick_count,
            SUM(CASE WHEN attendance_status = 'permission' THEN 1 ELSE 0 END) as permission_count
        ")->first();

        // total siswa aktif
        $totalStudentsQuery = Student::where('is_active', true);
        if ($user->isTeacher()) {
            $totalStudentsQuery->whereHas('currentClassPlacement', function (Builder $q) use ($assignedClassIds) {
                $q->whereIn('class_id', $assignedClassIds);
            });
        }

        $totalActiveStudents = $totalStudentsQuery->count();
        $onTime = (int) ($stats->on_time_count ?? 0);
        $late = (int) ($stats->late_count ?? 0);
        $presentTotal = $onTime + $late;
        $percentage = $totalActiveStudents > 0
            ? round(($presentTotal / $totalActiveStudents) * 100, 1)
            : 0;

        return [
            'date' => $today,
            'total_active_students' => $totalActiveStudents,
            'present' => $presentTotal,
            'on_time' => $onTime,
            'late' => $late,
            'absent' => (int) ($stats->absent_count ?? 0),
            'sick' => (int) ($stats->sick_count ?? 0),
            'permission' => (int) ($stats->permission_count ?? 0),
            'attendance_percentage' => $percentage,
        ];
    }

    private function emptySummary()
    {
        return [
            'date' => Carbon::now()->setTimezone('Asia/Jakarta')->toDateString(),
            'total_active_students' => 0,
            'present' => 0,
            'on_time' => 0,
            'late' => 0,
            'absent' => 0,
            'sick' => 0,
            'permission' => 0,
            'attendance_percentage' => 0,
        ];
    }
}
