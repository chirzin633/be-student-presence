<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HomeroomDashboardService;
use Illuminate\Http\Request;

class HomeroomDashboardController extends Controller
{
    public function __construct(private HomeroomDashboardService $homeroomService) {}

    public function summary(Request $request, $classId)
    {
        $data = $this->homeroomService->getClassSummary($request->user(), $classId);

        return response()->json(['data' => $data]);
    }

    public function monthlyRecap(Request $request, $classId)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $yearMonth = $validated['month'] ?? now('Asia/Jakarta')->format('Y-m');
        $data = $this->homeroomService->getMonthlyRecap($request->user(), $classId, $yearMonth);

        return response()->json(['data' => $data]);
    }

    public function lateAndAbsent(Request $request, $classId)
    {
        $data = $this->homeroomService->getLateAndAbsentStudents($request->user(), $classId);

        return response()->json(['data' => $data]);
    }

    public function earlyDismissals(Request $request, $classId)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $data = $this->homeroomService->getEarlyDismissals(
            $request->user(),
            $classId,
            $validated['month'] ?? null
        );

        return response()->json(['data' => $data]);
    }

    public function incidents(Request $request, $classId)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $data = $this->homeroomService->getIncidentHistory(
            $request->user(),
            $classId,
            $validated['month'] ?? null
        );

        return response()->json(['data' => $data]);
    }
}
