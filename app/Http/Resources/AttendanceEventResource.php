<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceEventResource extends JsonResource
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
            'student' => [
                'id' => $this->student?->id,
                'name' => $this->student?->full_name,
                'nis' => $this->student?->nis,
            ],
            'class' => [
                'id' => $this->classGroup?->id,
                'name' => $this->classGroup?->display_name,
            ],
            'type' => $this->type,
            'event_at' => $this->event_at?->toISOString(),
            'dismissal_reason' => $this->dismissal_reason,
            'granted_by' => $this->when(
                $this->granted_by,
                fn() => [
                    'id' => $this->granted_by,
                    'name' => $this->grantor?->name,
                ]
            ),
            'notes' => $this->notes,
            'recorded_by' => [
                'id' => $this->recorder?->id,
                'name' => $this->recorder?->name,
            ],
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
