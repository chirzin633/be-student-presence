<?php

namespace App\Services;

use App\Models\ConfigurationHistory;
use App\Models\SchoolCalendar;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SchoolCalendarService
{
    public function list($filters)
    {
        $query = SchoolCalendar::query();

        if (!empty($filters['search'])) {
            $search = addcslashes(trim($filters['search']), '%_\\');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (array_key_exists('is_school_day', $filters) && $filters['is_school_day'] !== '' && $filters['is_school_day'] !== null) {
            $query->where('is_school_day', filter_var($filters['is_school_day'], FILTER_VALIDATE_BOOLEAN));
        }

        // filter by date range overlap
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('start_date', '<=', $filters['end_date'])
                    ->where('end_date', '>=', $filters['start_date']);
            });
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->latest('start_date')->paginate($perPage);
    }

    public function create($data)
    {
        return DB::transaction(function () use ($data) {
            $data['is_school_day'] = ($data['category'] === 'school_activity');

            $entry = SchoolCalendar::create($data);

            activity()
                ->performedOn($entry)
                ->causedBy(Auth::user())
                ->withProperties(['attributes' => $entry->toArray()])
                ->log('School calendar entry created');


            $this->recordConfigHistory('school_calendar_created', null, $entry->title . ' (' . $entry->category . ')', $data['notes'] ?? null);

            return $entry;
        });
    }

    public function update(SchoolCalendar $entry, $data)
    {
        return DB::transaction(function () use ($entry, $data) {
            $oldAttributes = $entry->getOriginal();

            // Auto-update is_school_day jika category berubah
            if (isset($data['category'])) {
                $data['is_school_day'] = ($data['category'] === 'school_activity');
            }

            $entry->update($data);
            $changes = $entry->getChanges();

            activity()
                ->performedOn($entry)
                ->causedBy(Auth::user())
                ->withProperties([
                    'old' => array_intersect_key($oldAttributes, $changes),
                    'attributes' => $changes,
                ])
                ->log('School calendar entry updated');

            // record config history untuk perubahan signifikan
            if (!empty($changes)) {
                $summary = $entry->title . ' (' . $entry->category . ')';
                $this->recordConfigHistory(
                    'school_calendar_updated',
                    json_encode(array_intersect_key($oldAttributes, $changes)),
                    $summary,
                    $data['notes'] ?? null
                );
            }

            return $entry->fresh();
        });
    }

    public function deactivate(SchoolCalendar $entry)
    {
        DB::transaction(function () use ($entry) {
            $entry->delete();

            activity()
                ->performedOn($entry)
                ->causedBy(Auth::user())
                ->log('School calendar entry deactivated');

            $this->recordConfigHistory(
                'school_calendar_deactivated',
                $entry->title . ' (' . $entry->category . ')',
                null,
                null
            );
        });
    }

    private function recordConfigHistory($item, $previous, $new, $reason)
    {
        ConfigurationHistory::create([
            'user_id' => Auth::id(),
            'config_item' => $item,
            'previous_value' => $previous,
            'new_value' => $new ?? '',
            'reason' => $reason,
            'changed_at' => now(),
        ]);
    }
}
