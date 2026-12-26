<?php

namespace App\Services;

use App\Models\ClassGroup;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClassGroupService
{
    public function list($filters)
    {
        $query = ClassGroup::with(['academicYear', 'gradeLevel', 'major']);

        // search by display name components
        if (!empty($filters['search'])) {
            $search = addcslashes(trim($filters['search']), '%_\\');
            $query->where(function ($q) use ($search) {
                $q->where('group_number', 'like', "%{$search}%")
                    ->orWhereHas('gradeLevel', fn($gq) => $gq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('major', fn($mq) => $mq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('academicYear', fn($aq) => $aq->where('name', 'like', "%{$search}%"));
            });
        }

        // Filter by academic year
        if (!empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        // Filter by grade level
        if (!empty($filters['grade_level_id'])) {
            $query->where('grade_level_id', $filters['grade_level_id']);
        }

        // Filter by major
        if (!empty($filters['major_id'])) {
            $query->where('major_id', $filters['major_id']);
        }

        // Filter by active status
        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }


        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->orderBy('academic_year_id', 'desc')
            ->orderBy('grade_level_id')
            ->orderBy('major_id')
            ->orderBy('group_number')
            ->paginate($perPage);
    }

    public function create($data)
    {
        return DB::transaction(function () use ($data) {
            $class = ClassGroup::create($data);

            activity()
                ->performedOn($class)
                ->causedBy(Auth::user())
                ->withProperties(['attributes' => $class->toArray()])
                ->log('Class created');

            return $class->load(['academicYear', 'gradeLevel', 'major']);
        });
    }

    public function update(ClassGroup $class, $data)
    {
        return DB::transaction(function () use ($class, $data) {
            $oldAttributes = $class->getOriginal();
            $class->update($data);
            $changes = $class->getChanges();

            activity()
                ->performedOn($class)
                ->causedBy(Auth::user())
                ->withProperties([
                    'old' => array_intersect_key($oldAttributes, $changes),
                    'attributes' => $changes,
                ])
                ->log('Class updated');

            return $class->fresh(['academicYear', 'gradeLevel', 'major']);
        });
    }

    public function deactivate(ClassGroup $class)
    {
        DB::transaction(function () use ($class) {
            $class->update(['is_active' => false]);

            activity()
                ->performedOn($class)
                ->causedBy(Auth::user())
                ->log('Class deactivated');
        });
    }
}
