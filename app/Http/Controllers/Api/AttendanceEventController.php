<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceEventRequest;
use App\Http\Resources\AttendanceEventResource;
use App\Models\AttendanceEvent;
use App\Services\AttendanceEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceEventController extends Controller
{
    public function __construct(private AttendanceEventService $eventService) {}

    public function index(Request $request)
    {
        $events = $this->eventService->listEvents($request->only([
            'student_id',
            'type',
            'date',
            'class_id',
            'per_page',
        ]), $request->user());

        return response()->json([
            'data' => AttendanceEventResource::collection($events->items()),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ]
        ]);
    }

    public function store(StoreAttendanceEventRequest $request)
    {
        Gate::authorize('createForClass', [AttendanceEvent::class, $request->class_id]);

        $event = $this->eventService->createEvent(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'message' => 'Event berhasil dicatat.',
            'data' => new AttendanceEventResource($event),
        ], 201);
    }
}
