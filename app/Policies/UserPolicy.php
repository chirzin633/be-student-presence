<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function before(User $user, $ability, $target = null)
    {
        if ($ability === 'deactivate' && $target instanceof User && $user->id === $target->id) {
            return false;
        }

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

    public function update(User $user, User $model)
    {
        return false;
    }

    public function deactivate(User $user, User $model)
    {
        return false;
    }

    public function reactivate(User $user, User $model)
    {
        return false;
    }
}
