<?php

namespace App\Services;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\HomeroomAssignment;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class HomeroomDashboardService
{
    public function validateHomeroomAccess(User $user, $classId)
    {
        if (!HomeroomAssignment::isHomeroomOf($user->id, $classId)) {
            abort(403, 'Anda bukan wali kelas aktif untuk kelas ini.');
        }
    }

    public function getClassSummary(User $user, $classId)
    {
        $this->validateHomeroomAccess($user, $classId);

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $stats = AttendanceRecord::onDate($today)
            ->where('class_id', $classId)
            ->selectRaw("
                COUNT(*) as total_records,
                SUM(CASE WHEN attendance_status = 'present' AND arrival_status = 'on_time' THEN 1 ELSE 0 END) as on_time_count,
                SUM(CASE WHEN attendance_status = 'present' AND arrival_status = 'late' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN attendance_status = 'sick' THEN 1 ELSE 0 END) as sick_count,
                SUM(CASE WHEN attendance_status = 'permission' THEN 1 ELSE 0 END) as permission_count
            ")
            ->first();

        $totalActiveStudents = Student::where('is_active', true)
            ->whereHas('currentClassPlacement', fn(Builder $q) => $q->where('class_id', $classId))
            ->count();


        $onTime = (int) ($stats->on_time_count ?? 0);
        $late = (int) ($stats->late_count ?? 0);
        $presentTotal = $onTime + $late;
        $percentage = $totalActiveStudents > 0
            ? round(($presentTotal / $totalActiveStudents) * 100, 1)
            : 0;

        return  [
            'date' => $today,
            'class_id' => $classId,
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

    public function getMonthlyRecap(User $user, $classId, $yearMonth)
    {
        $this->validateHomeroomAccess($user, $classId);

        $startDate = Carbon::parse($yearMonth . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($yearMonth . '-01')->endOfMonth()->toDateString();

        $records = AttendanceRecord::where('class_id', $classId)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->with('student')
            ->get()
            ->groupBy('student_id');

        $students = [];

        foreach ($records as $studentRecords) {
            $first = $studentRecords->first();
            $students[] = [
                'student_id' => $first?->student_id,
                'student_name' => $first?->student?->full_name ?? '-',
                'nis' => $first?->student?->nis,
                'present_days' => $studentRecords->where('attendance_status', 'present')->count(),
                'late_days' => $studentRecords->where('arrival_status', 'late')->count(),
                'absent_days' => $studentRecords->where('attendance_status', 'absent')->count(),
                'sick_days' => $studentRecords->where('attendance_status', 'sick')->count(),
                'permission_days' => $studentRecords->where('attendance_status', 'permission')->count(),
                'total_school_days' => $studentRecords->count(),
            ];
        }

        return [
            'month' => $yearMonth,
            'class_id' => $classId,
            'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            'students' => $students,
        ];
    }

    public function getLateAndAbsentStudents(User $user, $classId)
    {
        $this->validateHomeroomAccess($user, $classId);

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $records = AttendanceRecord::onDate($today)
            ->where('class_id', $classId)
            ->where(function (Builder $q) {
                $q->where('attendance_status', 'absent')
                    ->orWhere('arrival_status', 'late');
            })
            ->with('student')
            ->get();

        return  [
            'date' => $today,
            'class_id' => $classId,
            'students' => $records->map(fn($r) => [
                'student_id' => $r->student_id,
                'student_name' => $r->student?->full_name,
                'nis' => $r->student?->nis,
                'attendance_status' => $r->attendance_status,
                'arrival_status' => $r->arrival_status,
                'scanned_at' => $r->scanned_at?->setTimezone('Asia/Jakarta')->format('H:i:s'),
            ]),
        ];
    }

    public function getEarlyDismissals(User $user, $classId, $yearMonth = null)
    {
        $this->validateHomeroomAccess($user, $classId);

        [$startDate, $endDate] = $this->resolveMonthRange($yearMonth);

        $events = AttendanceEvent::earlyDismissals()
            ->where('class_id', $classId)
            ->whereBetween('event_at', [$startDate, $endDate])
            ->with(['student', 'recorder', 'grantor'])
            ->latest('event_at')
            ->get();

        return [
            'class_id' => $classId,
            'events' => $events->map(fn($e) => [
                'id' => $e->id,
                'student_name' => $e->student?->full_name,
                'nis' => $e->student?->nis,
                'event_at' => $e->event_at?->setTimezone('Asia/Jakarta')->toISOString(),
                'dismissal_reason' => $e->dismissal_reason,
                'granted_by' => $e->grantor?->name,
                'recorded_by' => $e->recorder?->name,
                'notes' => $e->notes,
            ]),
        ];
    }

    public function getIncidentHistory(User $user, $classId, $yearMonth = null)
    {
        $this->validateHomeroomAccess($user, $classId);

        [$startDate, $endDate] = $this->resolveMonthRange($yearMonth);

        $events = AttendanceEvent::incidents()
            ->where('class_id', $classId)
            ->whereBetween('event_at', [$startDate, $endDate])
            ->with(['student', 'recorder'])
            ->latest('event_at')
            ->get();

        return [
            'class_id' => $classId,
            'events' => $events->map(fn($e) => [
                'id' => $e->id,
                'student_name' => $e->student?->full_name,
                'nis' => $e->student?->nis,
                'type' => $e->type,
                'event_at' => $e->event_at?->setTimezone('Asia/Jakarta')->toISOString(),
                'recorded_by' => $e->recorder?->name,
                'notes' => $e->notes,
            ]),
        ];
    }

    private function resolveMonthRange($yearMonth)
    {
        $base = $yearMonth
            ? Carbon::createFromFormat('!Y-m', $yearMonth, 'Asia/Jakarta')
            : now('Asia/Jakarta');

        return [
            $base->copy()->startOfMonth()->utc(),
            $base->copy()->endOfMonth()->utc(),
        ];
    }
}
