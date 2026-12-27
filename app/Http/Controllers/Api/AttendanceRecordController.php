<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAttendanceRecordRequest;
use App\Http\Requests\StoreAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use App\Services\AttendanceRecordService;
use Illuminate\Support\Facades\Gate;

class AttendanceRecordController extends Controller
{
    public function __construct(private AttendanceRecordService $service) {}

    public function index(IndexAttendanceRecordRequest $request)
    {
        Gate::authorize('viewAny', AttendanceRecord::class);

        return AttendanceRecordResource::collection($this->service->list($request->validated()));
    }

    public function store(StoreAttendanceRecordRequest $request)
    {
        $data = $request->validated();
        $placement = $this->service->placementFor($data['student_id'], $data['attendance_date']);

        Gate::authorize('createForClass', [AttendanceRecord::class, $placement->class_id]);

        $record = $this->service->createManual($data, $placement);

        return (new AttendanceRecordResource($record))
            ->response()
            ->setStatusCode(201);
    }
}
