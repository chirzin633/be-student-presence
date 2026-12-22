<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceCorrectionResource extends JsonResource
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
            'attendance_record_id' => $this->attendance_record_id,
            'corrected_by' => [
                'id' => $this->corrector?->id,
                'name' => $this->corrector?->name,
            ],
            'previous_attendance_status' => $this->previous_attendance_status,
            'new_attendance_status' => $this->new_attendance_status,
            'previous_arrival_status' => $this->previous_arrival_status,
            'new_arrival_status' => $this->new_arrival_status,
            'reason' => $this->reason,
            'notes' => $this->notes,
            'corrected_at' => $this->corrected_at?->toISOString(),
        ];
    }
}
