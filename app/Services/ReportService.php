<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;

class ReportService
{
    public function buildAttendanceQuery(User $user, $filters)
    {
        $query = AttendanceRecord::with(['student', 'classGroup.gradeLevel', 'classGroup.major', 'academicYear']);

        if ($user->isTeacher()) {
            $assignedClassIds = $user->teachingAssignments()
                ->active()
                ->pluck('class_id')
                ->toArray();

            if (empty($assignedClassIds)) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereIn('class_id', $assignedClassIds);
        }

        // filter by date range
        if (!empty($filters['start_date'])) {
            $query->where('attendance_date', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->where('attendance_date', '<=', $filters['end_date']);
        }

        // filter by academic year
        if (!empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        // filter by class
        if (!empty($filters['class_id'])) {
            $query->where('class_id', $filters['class_id']);
        }

        // filter by attendance status
        if (!empty($filters['attendance_status'])) {
            $query->where('attendance_status', $filters['attendance_status']);
        }

        // filter by student
        if (!empty($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }

        return $query
            ->orderBy('attendance_date')
            ->orderBy(
                Student::select('full_name')
                    ->whereColumn('students.id', 'attendance_records.student_id')
                    ->limit(1)
            );
    }

    public function dailyRecap(User $user, $date)
    {
        $records = $this->buildAttendanceQuery($user, ['start_date' => $date, 'end_date' => $date])
            ->get();

        $grouped = $records->groupBy(fn($r) => $r->classGroup?->display_name ?? '-');

        $summary = [];
        foreach ($grouped as $className => $classRecords) {
            $summary[] = [
                'class_name' => $className,
                'total' => $classRecords->count(),
                'on_time' => $classRecords->where('arrival_status', 'on_time')->count(),
                'late' => $classRecords->where('arrival_status', 'late')->count(),
                'absent' => $classRecords->where('attendance_status', 'absent')->count(),
                'sick' => $classRecords->where('attendance_status', 'sick')->count(),
                'permission' => $classRecords->where('attendance_status', 'permission')->count(),
            ];
        }

        return [
            'date' => $date,
            'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            'classes' => $summary,
        ];
    }

    public function monthlyRecap(User $user, $yearMonth)
    {
        $startDate = Carbon::parse($yearMonth . '-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($yearMonth . '-01')->endOfMonth()->toDateString();

        $records = $this->buildAttendanceQuery($user, [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ])->get();

        $grouped = $records->groupBy('student_id');
        $students = [];

        foreach ($grouped as $studentRecords) {
            $first = $studentRecords->first();

            $students[] = [
                'student_id' => $first?->student_id,
                'student_name' => $first?->student?->full_name ?? '-',
                'nis' => $first?->student?->nis,
                'class_name' => $first?->classGroup?->display_name ?? '-',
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
            'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            'students' => $students,
        ];
    }

    public function studentReport(User $user, $studentId, $filters)
    {
        $filters['student_id'] = $studentId;

        $records = $this->buildAttendanceQuery($user, $filters)->get();

        return [
            'student' => [
                'id' => $records->first()?->student?->id,
                'name' => $records->first()?->student?->full_name,
                'nis' => $records->first()?->student?->nis,
            ],
            'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            'records' => $records->map(fn($r) => [
                'date' => $r->attendance_date->toDateString(),
                'class_name' => $r->classGroup?->display_name,
                'academic_year' => $r->academicYear?->name,
                'attendance_status' => $r->attendance_status,
                'arrival_status' => $r->arrival_status,
                'scanned_at' => $r->scanned_at?->setTimezone('Asia/Jakarta')->format('H:i:s'),
            ])
        ];
    }

    public function lateReport(User $user, $filters)
    {
        $filters['attendance_status'] = 'present';

        $records = $this->buildAttendanceQuery($user, $filters)
            ->where('arrival_status', 'late')
            ->get();

        return [
            'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            'records' => $records->map(fn($r) => [
                'date' => $r->attendance_date->toDateString(),
                'student_name' => $r->student?->full_name,
                'nis' => $r->student?->nis,
                'class_name' => $r->classGroup?->display_name,
                'scanned_at' => $r->scanned_at?->setTimezone('Asia/Jakarta')->format('H:i:s'),
            ]),
        ];
    }
}
