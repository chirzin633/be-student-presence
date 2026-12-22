<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StudentResource extends JsonResource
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
            'nis' => $this->nis,
            'full_name' => $this->full_name,
            'gender' => $this->gender,
            'place_of_birth' => $this->place_of_birth,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'address' => $this->address,
            'photo_path' => $this->photo_path,
            'photo_url' => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
            'is_active' => $this->is_active,
            'active_barcode' => $this->whenLoaded('activeBarcode', fn() => [
                'value' => $this->activeBarcode->barcode_value,
            ]),
            'current_class' => $this->whenLoaded('currentClassPlacement', fn() => [
                'id' => $this->currentClassPlacement->class_id,
                'name' => $this->currentClassPlacement->classGroup?->display_name,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
