<?php

namespace App\Policies;

use App\Models\AttendanceDevice;
use App\Models\User;

class AttendanceDevicePolicy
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
        return false;
    }

    public function create(User $user)
    {
        return false;
    }

    public function update(User $user, AttendanceDevice $device)
    {
        return false;
    }

    public function disable(User $user, AttendanceDevice $device)
    {
        return false;
    }
}
