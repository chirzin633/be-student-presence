<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'student_name' => $this->student?->full_name,
            'nis' => $this->student?->nis,
            'class_name' => $this->classGroup?->display_name,
            'attendance_date' => $this->attendance_date?->toDateString(),
            'attendance_status' => $this->attendance_status,
            'arrival_status' => $this->arrival_status,
            'scanned_at' => $this->scanned_at?->toISOString(),
            'synced_at' => $this->synced_at?->toISOString(),
            'transaction_uuid' => $this->transaction_uuid,
            'notes' => $this->notes,
        ];
    }
}
