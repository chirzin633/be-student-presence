<?php

namespace App\Services;

use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use Illuminate\Support\Facades\DB;

class AttendanceCorrectionService
{
    public function createCorrection(AttendanceRecord $record, $data, $userId)
    {
        return DB::transaction(function () use ($record, $data, $userId) {

            $lockedRecord = AttendanceRecord::lockForUpdate()->findOrFail($record->id);

            $newArrivalStatus = $data['new_attendance_status'] === 'present'
                ? $data['new_arrival_status']
                : 'na';

            $correction = AttendanceCorrection::create([
                'attendance_record_id' => $lockedRecord->id,
                'corrected_by' => $userId,
                'previous_attendance_status' => $lockedRecord->attendance_status,
                'new_attendance_status' => $data['new_attendance_status'],
                'previous_arrival_status' => $lockedRecord->arrival_status,
                'new_arrival_status' => $newArrivalStatus,
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'corrected_at' => now(),
            ]);

            $lockedRecord->update([
                'attendance_status' => $data['new_attendance_status'],
                'arrival_status' => $newArrivalStatus,
            ]);

            activity()
                ->performedOn($lockedRecord)
                ->causedBy($userId)
                ->withProperties([
                    'correction_id' => $correction->id,
                    'previous' => [
                        'attendance_status' => $correction->previous_attendance_status,
                        'arrival_status' => $correction->previous_arrival_status,
                    ],
                    'new' => [
                        'attendance_status' => $correction->new_attendance_status,
                        'arrival_status' => $correction->new_arrival_status,
                    ],
                    'reason' => $correction->reason,
                ])
                ->log('Attendance corrected');

            return $correction->load('corrector');
        });
    }

    public function getCorrectionsForRecord($recordId)
    {
        return AttendanceCorrection::forRecord($recordId)
            ->with('corrector')
            ->get();
    }
}
