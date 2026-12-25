<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoginActivityLog;
use Illuminate\Http\Request;

class LoginActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'activity_type' => ['nullable', 'string', 'max:50'],
            'is_successful' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = LoginActivityLog::with('user:id,name,email');

        // filter by date range
        if (!empty($filters['start_date'])) {
            $query->where('logged_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->where('logged_at', '<=', $filters['end_date'] . ' 23:59:59');
        }

        // filter by user
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        // filter by activity type
        if (!empty($filters['activity_type'])) {
            $query->ofType($filters['activity_type']);
        }

        // filter by success status
        if (array_key_exists('is_successful', $filters) && $filters['is_successful'] !== null) {
            filter_var($filters['is_successful'], FILTER_VALIDATE_BOOLEAN)
                ? $query->successful()
                : $query->failed();
        }

        // search by email
        if (!empty($filters['search'])) {
            $search = addcslashes(trim($filters['search']), '%_\\');
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $logs = $query->latest('logged_at')
            ->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'data' => $logs->map(fn($log) => [
                'id' => $log->id,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'email' => $log->email,
                'activity_type' => $log->activity_type,
                'is_successful' => $log->is_successful,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'logged_at' => $log->logged_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }
}
