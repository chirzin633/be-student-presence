<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolCalendarRequest;
use App\Http\Requests\UpdateSchoolCalendarRequest;
use App\Http\Resources\SchoolCalendarResource;
use App\Models\SchoolCalendar;
use App\Services\SchoolCalendarService;
use Illuminate\Http\Request;

class SchoolCalendarController extends Controller
{
    public function __construct(private SchoolCalendarService $calendarService) {}

    public function index(Request $request)
    {
        $entries = $this->calendarService->list($request->only([
            'search',
            'category',
            'is_school_day',
            'start_date',
            'end_date',
            'per_page',
        ]));

        return response()->json([
            'data' => SchoolCalendarResource::collection($entries->items()),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    public function show(SchoolCalendar $schoolCalendar)
    {
        return response()->json([
            'data' => new SchoolCalendarResource($schoolCalendar),
        ]);
    }

    public function store(StoreSchoolCalendarRequest $request)
    {
        $entry = $this->calendarService->create($request->validated());

        return response()->json([
            'message' => 'Entri kalender berhasil ditambahkan.',
            'data' => new SchoolCalendarResource($entry),
        ], 201);
    }

    public function update(UpdateSchoolCalendarRequest $request, SchoolCalendar $schoolCalendar)
    {
        $entry = $this->calendarService->update($schoolCalendar, $request->validated());

        return response()->json([
            'message' => 'Entri kalender berhasil diperbarui.',
            'data' => new SchoolCalendarResource($entry),
        ]);
    }

    public function deactivate(SchoolCalendar $schoolCalendar)
    {
        $this->calendarService->deactivate($schoolCalendar);

        return response()->json([
            'message' => 'Entri kalender berhasil dinonaktifkan.',
        ]);
    }
}
