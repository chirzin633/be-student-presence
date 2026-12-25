<?php

namespace App\Services;

use App\Models\GradeLevel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GradeLevelService
{
   public function list($filters)
   {
      $query = GradeLevel::query();

      if (!empty($filters['search'])) {
         $search = addcslashes(trim($filters['search']), '%_\\');
         $query->where('name', 'like', "%{$search}%");
      }

      if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
         $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
      }

      $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

      return $query->orderBy('sort_order')->orderBy('name')->paginate($perPage);
   }

   public function create($data)
   {
      return DB::transaction(function () use ($data) {
         $grade = GradeLevel::create($data);

         activity()
            ->performedOn($grade)
            ->causedBy(Auth::user())
            ->withProperties(['attributes' => $grade->toArray()])
            ->log('Grade level created');

         return $grade;
      });
   }

   public function update(GradeLevel $grade, $data)
   {
      return DB::transaction(function () use ($grade, $data) {
         $oldAttributes = $grade->getOriginal();
         $grade->update($data);
         $changes = $grade->getChanges();

         activity()
            ->performedOn($grade)
            ->causedBy(Auth::user())
            ->withProperties([
               'old' => array_intersect_key($oldAttributes, $changes),
               'attributes' => $changes,
            ])
            ->log('Grade level updated');

         return $grade->fresh();
      });
   }

   public function deactivate(GradeLevel $grade)
   {
      DB::transaction(function () use ($grade) {
         $grade->update(['is_active' => false]);

         activity()
            ->performedOn($grade)
            ->causedBy(Auth::user())
            ->log('Grade level deactivated');
      });
   }
}
