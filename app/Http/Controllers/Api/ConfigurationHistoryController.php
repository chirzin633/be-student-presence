<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfigurationHistory;
use Illuminate\Http\Request;

class ConfigurationHistoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'config_item' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = ConfigurationHistory::with('user:id,name');

        // filter by date range
        if (!empty($filters['start_date'])) {
            $query->where('changed_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->where('changed_at', '<=', $filters['end_date'] . ' 23:59:59');
        }

        // filter by user
        if (!empty($filters['user_id'])) {
            $query->byUser($filters['user_id']);
        }

        // filter by config item
        if (!empty($filters['config_item'])) {
            $query->forItem($filters['config_item']);
        }

        $history = $query->latest('changed_at')
            ->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'data' => $history->map(fn($item) => [
                'id' => $item->id,
                'config_item' => $item->config_item,
                'previous_value' => $item->previous_value,
                'new_value' => $item->new_value,
                'reason' => $item->reason,
                'changed_by' => $item->user ? [
                    'id' => $item->user->id,
                    'name' => $item->user->name,
                ] : null,
                'changed_at' => $item->changed_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ],
        ]);
    }
}
