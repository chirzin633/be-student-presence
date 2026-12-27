<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\TeacherClassAssignment;
use App\Models\User;

class AttendanceRecordPolicy
{
    // admin boleh apa saja
    public function before(User $user, $ability)
    {
        if ($ability === 'delete') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    // guru bisa melihat record absensi jika kelasnya ditugaskan
    public function view(User $user, AttendanceRecord $record)
    {
        return TeacherClassAssignment::teacherHasActiveAssignment(
            $user->id,
            $record->class_id
        );
    }

    public function viewAny(User $user)
    {
        return $user->isTeacher();
    }

    // guru boleh mengoreksi absensi hanya untuk kelas yang ditugaskan.
    public function correct(User $user, AttendanceRecord $record)
    {
        return $user->isTeacher() && TeacherClassAssignment::teacherHasActiveAssignment(
            $user->id,
            $record->class_id
        );
    }

    public function createForClass(User $user, $classId)
    {
        return $user->isTeacher()
            && TeacherClassAssignment::teacherHasActiveAssignment($user->id, $classId);
    }

    public function delete(User $user, AttendanceRecord $record)
    {
        return false;
    }
}
