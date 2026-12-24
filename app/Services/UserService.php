<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function listTeachers($filters)
    {
        $query = User::where('role', 'teacher');

        if (!empty($filters['search'])) {
            $search = addcslashes(trim($filters['search']), '%_\\');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }


        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->latest('created_at')->paginate($perPage);
    }

    public function createTeacher($data)
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'teacher',
                'is_active' => true,
            ]);

            activity()
                ->performedOn($user)
                ->withProperties(['attributes' => ['name' => $user->name, 'email' => $user->email]])
                ->log('Teacher created');

            return $user;
        });
    }

    public function updateTeacher(User $user, $data)
    {
        return DB::transaction(function () use ($user, $data) {
            $oldAttributes = $user->getOriginal();

            $user->update($data);
            $changes = $user->getChanges();

            activity()
                ->performedOn($user)
                ->withProperties([
                    'old' => Arr::only($oldAttributes, array_keys($changes)),
                    'attributes' => $changes,
                ])
                ->log('Teacher updated');

            return $user->fresh();
        });
    }

    public function deactivateTeacher(User $user)
    {
        DB::transaction(function () use ($user) {
            $user->update(['is_active' => false]);

            $user->tokens()->delete();

            activity()
                ->performedOn($user)
                ->log('Teacher deactivated');
        });
    }

    public function reactivateTeacher(User $user)
    {
        DB::transaction(function () use ($user) {
            $user->update(['is_active' => true]);

            activity()
                ->performedOn($user)
                ->log('Teacher reactivated');
        });
    }

    public function resetPassword(User $user, $newPassword)
    {
        DB::transaction(function () use ($user, $newPassword) {
            $user->update(['password' => Hash::make($newPassword)]);

            $user->tokens()->delete();

            activity()
                ->performedOn($user)
                ->log('Teacher password reset');
        });
    }
}
