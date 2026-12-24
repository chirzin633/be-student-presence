<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceSyncLogResource extends JsonResource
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
            'transaction_uuid' => $this->transaction_uuid,
            'status' => $this->status,
            'retry_count' => $this->retry_count,
            'records_processed' => $this->records_processed,
            'error_message' => $this->error_message,
            'synced_at' => $this->synced_at?->toISOString(),
        ];
    }
}
