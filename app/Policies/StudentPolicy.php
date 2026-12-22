<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function before(User $user)
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user)
    {
        return $user->isTeacher();
    }

    public function view(User $user, Student $student)
    {
        return $user->isTeacher();
    }

    public function create(User $user)
    {
        return false;
    }

    public function update(User $user, Student $student)
    {
        return false;
    }

    public function deactivate(User $user, Student $student)
    {
        return false;
    }

    public function reactivate(User $user, Student $student)
    {
        return false;
    }
}
