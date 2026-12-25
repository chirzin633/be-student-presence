<?php

namespace App\Services;

use App\Models\Major;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MajorService
{
    public function list($filters)
    {
        $query = Major::query();

        if (!empty($filters['search'])) {
            $search = addcslashes(trim($filters['search']), '%_\\');
            $query->where('name', 'like', "%{$search}%");
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->orderBy('sort_order')->orderBy('name')
            ->paginate($perPage);
    }

    public function create($data)
    {
        return DB::transaction(function () use ($data) {
            $major = Major::create($data);

            activity()
                ->performedOn($major)
                ->causedBy(Auth::user())
                ->withProperties(['attributes' => $major->toArray()])
                ->log('Major created');

            return $major;
        });
    }

    public function update(Major $major, $data)
    {
        return DB::transaction(function () use ($major, $data) {
            $oldAttributes = $major->getOriginal();
            $major->update($data);
            $changes = $major->getChanges();

            activity()
                ->performedOn($major)
                ->causedBy(Auth::user())
                ->withProperties([
                    'old' => array_intersect_key($oldAttributes, $changes),
                    'attributes' => $changes,
                ])
                ->log('Major updated');

            return $major->fresh();
        });
    }

    public function deactivate(Major $major)
    {
        DB::transaction(function () use ($major) {
            $major->update(['is_active' => false]);

            activity()
                ->performedOn($major)
                ->causedBy(Auth::user())
                ->log('Major deactivated');
        });
    }
}
