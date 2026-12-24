<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ConfigurationHistory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AcademicYearService
{
    public function list($filters)
    {
        $query = AcademicYear::query();

        if (!empty($filters['search'])) {
            $search = addcslashes(trim($filters['search']), '%_\\');
            $query->where('name', 'like', "%{$search}%");
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->latest('start_date')->paginate($perPage);
    }

    public function create($data)
    {
        return DB::transaction(function () use ($data) {

            if (!empty($data['is_active'])) {
                AcademicYear::where('is_active', true)->update(['is_active' => false]);
            }

            $year = AcademicYear::create($data);

            activity()
                ->performedOn($year)
                ->withProperties(['attributes' => $year->toArray()])
                ->log('Academic year created.');

            return $year;
        });
    }

    public function update(AcademicYear $year, $data)
    {
        return DB::transaction(function () use ($year, $data) {
            $oldAttributes = $year->getOriginal();

            if (!empty($data['is_active']) && !$year->is_active) {
                AcademicYear::where('id', '!=', $year->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $year->update($data);
            $changes = $year->getChanges();

            activity()
                ->performedOn($year)
                ->withProperties([
                    'old' => Arr::only($oldAttributes, array_keys($changes)),
                    'attributes' => $changes,
                ])
                ->log('Academic year updated');

            // Catat di configuration history jika ada perubahan status aktif
            if (array_key_exists('is_active', $data) && (bool) $data['is_active'] !== (bool) $oldAttributes['is_active']) {
                $oldStatus = $oldAttributes['is_active'] ? 'active' : 'inactive';
                $newStatus = $year->is_active ? 'active' : 'inactive';

                ConfigurationHistory::create([
                    'user_id' => Auth::id(),
                    'config_item' => 'academic_year_active',
                    'previous_value' => "{$oldAttributes['name']} ({$oldStatus})",
                    'new_value' => "{$year->name} ({$newStatus})",
                    'reason' => $data['notes'] ?? null,
                    'changed_at' => now(),
                ]);
            }

            return $year->fresh();
        });
    }

    public function deactivate(AcademicYear $year)
    {
        DB::transaction(function () use ($year) {
            $year->update(['is_active' => false]);

            activity()
                ->performedOn($year)
                ->log('Academic year deactivated');
        });
    }
}
