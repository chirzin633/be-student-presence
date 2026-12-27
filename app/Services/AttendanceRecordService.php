<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\SchoolCalendar;
use App\Models\StudentClassPlacement;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AttendanceRecordService
{
    public function list($filters)
    {
        $query = AttendanceRecord::with(['student', 'classGroup.gradeLevel', 'classGroup.major']);

        if (!empty($filters['search'])) {
            $search = addcslashes(trim($filters['search']), '%_\\');

            $query->whereHas('student', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhereHas('barcodes', fn($b) => $b->where('barcode_value', 'like', "%{$search}%"));
                });
            });
        }

        if (!empty($filters['start_date'])) {
            $query->where('attendance_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('attendance_date', '<=', $filters['end_date']);
        }

        if (!empty($filters['class_id'])) {
            $query->where('class_id', $filters['class_id']);
        }

        if (!empty($filters['attendance_status'])) {
            $query->where('attendance_status', $filters['attendance_status']);
        }

        return $query->latest('attendance_date')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function placementFor($studentId, $date)
    {
        $placement = StudentClassPlacement::effectiveOn($date)
            ->where('student_id', $studentId)
            ->latest('start_date')
            ->first();

        if (!$placement) {
            throw new DomainException('Siswa tidak memiliki penempatan kelas pada tanggal tersebut.');
        }

        return $placement;
    }

    public function createManual($data, StudentClassPlacement $placement)
    {
        if (!SchoolCalendar::checkIsSchoolDay($data['attendance_date'])) {
            throw new DomainException('Tanggal tersebut bukan hari sekolah.');
        }

        try {
            return DB::transaction(function () use ($data, $placement) {
                $record = AttendanceRecord::create([
                    'student_id' => $data['student_id'],
                    'class_id' => $placement->class_id,
                    'academic_year_id' => $placement->academic_year_id,
                    'attendance_date' => $data['attendance_date'],
                    'attendance_status' => $data['attendance_status'],
                    'arrival_status' => 'na',
                    'notes' => $data['reason'],
                ]);

                activity()
                    ->performedOn($record)
                    ->withProperties([
                        'attendance_status' => $record->attendance_status,
                        'reason' => $data['reason'],
                    ])
                    ->log('Attendance status set manually');

                return $record->load(['student', 'classGroup.gradeLevel', 'classGroup.major']);
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Absensi siswa pada tanggal ini sudah ada. Gunakan fitur koreksi.');
        }
    }
}
