<?php

namespace App\Services;

use App\Models\AttendanceEvent;
use App\Models\StudentClassPlacement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceEventService
{
    public function createEvent($data, $userId)
    {
        return DB::transaction(function () use ($data, $userId) {

            $eventDate = Carbon::parse($data['event_at'])
                ->setTimezone('Asia/Jakarta')
                ->toDateString();

            $placementExists = StudentClassPlacement::effectiveOn($eventDate)
                ->where('student_id', $data['student_id'])
                ->where('class_id', $data['class_id'])
                ->where('academic_year_id', $data['academic_year_id'])
                ->exists();

            if (!$placementExists) {
                throw ValidationException::withMessages([
                    'student_id' => ['Siswa tidak terdaftar di kelas dan tahun ajaran tersebut pada tanggal kejadian.'],
                ]);
            }

            $event = AttendanceEvent::create([
                'student_id' => $data['student_id'],
                'class_id' => $data['class_id'],
                'academic_year_id' => $data['academic_year_id'],
                'recorded_by' => $userId,
                'type' => $data['type'],
                'event_at' => $data['event_at'],
                'dismissal_reason' => $data['dismissal_reason'] ?? null,
                'granted_by' => $data['granted_by'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            activity()
                ->performedOn($event)
                ->causedBy($userId)
                ->withProperties(['attributes' => $event->toArray()])
                ->log('Attendance event recorded');

            return $event->load([
                'student',
                'classGroup.gradeLevel',
                'classGroup.major',
                'recorder',
                'grantor',
            ]);
        });
    }

    public function listEvents($filters, User $user)
    {
        $query = AttendanceEvent::with([
            'student',
            'classGroup.gradeLevel',
            'classGroup.major',
            'recorder',
            'grantor'
        ]);


        if ($user->isTeacher()) {
            $assignedClassIds = $user->teachingAssignments()
                ->active()
                ->pluck('class_id');

            if ($assignedClassIds->isEmpty()) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('class_id', $assignedClassIds);
            }
        }

        if (!empty($filters['student_id'])) {
            $query->forStudent($filters['student_id']);
        }

        if (!empty($filters['type'])) {
            $query->ofType($filters['type']);
        }

        if (!empty($filters['date'])) {
            $query->onDate($filters['date']);
        }

        if (!empty($filters['class_id'])) {
            $query->where('class_id', $filters['class_id']);
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->latest('event_at')->paginate($perPage);
    }
}
