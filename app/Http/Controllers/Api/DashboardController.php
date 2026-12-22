<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function summary(Request $request)
    {
        $summary = $this->dashboardService->getTodaySummary(($request->user()));

        return response()->json([
            'data' => $summary
        ]);
    }
}
