<?php

namespace App\Policies;

use App\Models\AttendanceEvent;
use App\Models\TeacherClassAssignment;
use App\Models\User;

class AttendanceEventPolicy
{
    public function before(User $user)
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function view(User $user, AttendanceEvent $event)
    {
        return TeacherClassAssignment::teacherHasActiveAssignment(
            $user->id,
            $event->class_id
        );
    }

    public function createForClass(User $user, $classId)
    {
        return TeacherClassAssignment::teacherHasActiveAssignment(
            $user->id,
            $classId
        );
    }
}
