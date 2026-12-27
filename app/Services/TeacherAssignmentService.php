<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\HomeroomAssignment;
use App\Models\TeacherClassAssignment;
use Illuminate\Support\Facades\DB;

class TeacherAssignmentService
{
    public function assignTeaching($userId, $classId, $academicYearId)
    {
        return DB::transaction(function () use ($userId, $classId, $academicYearId) {
            $assignment = TeacherClassAssignment::firstOrCreate(
                [
                    'user_id' => $userId,
                    'class_id' => $classId,
                    'academic_year_id' => $academicYearId,
                ],
                ['is_active' => true]
            );

            // Jika sebelumnya nonaktif, aktifkan kembali
            if (!$assignment->is_active) {
                $assignment->update(['is_active' => true]);
            }

            activity()
                ->performedOn($assignment)
                ->log('Teacher assigned to class');

            return $assignment->fresh();
        });
    }

    public function unassignTeaching($userId, $classId, $academicYearId)
    {
        DB::transaction(function () use ($userId, $classId, $academicYearId) {
            $assignment = TeacherClassAssignment::where([
                'user_id' => $userId,
                'class_id' => $classId,
                'academic_year_id' => $academicYearId,
            ])->first();

            if ($assignment) {
                $assignment->update(['is_active' => false, 'ended_at' => now()]);

                activity()
                    ->performedOn($assignment)
                    ->log('Teacher unassigned from class');
            }
        });
    }

    public function assignHomeroom($userId, $classId, $academicYearId)
    {
        return DB::transaction(function () use ($userId, $classId, $academicYearId) {

            ClassGroup::lockForUpdate()->findOrFail($classId);

            $current = HomeroomAssignment::forClass($classId)
                ->where('academic_year_id', $academicYearId)
                ->active()
                ->first();

            if ($current && (int) $current->user_id === (int) $userId) {
                return $current;
            }

            $current?->update(['is_active' => false, 'ended_at' => now()]);

            $assignment = HomeroomAssignment::create([
                'user_id' => $userId,
                'class_id' => $classId,
                'academic_year_id' => $academicYearId,
                'is_active' => true,
            ]);

            activity()
                ->performedOn($assignment)
                ->withProperties(['previous_user_id' => $current?->user_id])
                ->log('Homeroom teacher assigned');

            return $assignment->fresh();
        });
    }

    public function unassignHomeroom($classId, $academicYearId)
    {
        DB::transaction(function () use ($classId, $academicYearId) {
            $assignment = HomeroomAssignment::where([
                'class_id' => $classId,
                'academic_year_id' => $academicYearId,
                'is_active' => true,
            ])->first();

            if ($assignment) {
                $assignment->update(['is_active' => false]);

                activity()
                    ->performedOn($assignment)
                    ->log('Homeroom teacher unassigned');
            }
        });
    }
}
