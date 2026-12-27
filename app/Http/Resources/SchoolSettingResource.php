<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SchoolSettingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return [
            'id' => $this->id,
            'school_name' => $this->school_name,
            'school_logo_path' => $this->school_logo_path,
            'school_logo_url' => $this->school_logo_path
                ? $disk->url($this->school_logo_path)
                : null,
            'school_address' => $this->school_address,
            'school_phone' => $this->school_phone,
            'school_email' => $this->school_email,
            'school_days' => $this->schoolDays(),

            'attendance_opening_time' => $this->attendance_opening_time instanceof Carbon
                ? $this->attendance_opening_time->format('H:i')
                : $this->attendance_opening_time,
            'on_time_deadline' => $this->on_time_deadline instanceof Carbon
                ? $this->on_time_deadline->format('H:i')
                : $this->on_time_deadline,
            'attendance_closing_time' => $this->attendance_closing_time instanceof Carbon
                ? $this->attendance_closing_time->format('H:i')
                : $this->attendance_closing_time,
            'notes' => $this->notes,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
