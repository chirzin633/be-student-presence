<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class AttendanceSyncLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'device_id',
        'transaction_uuid',
        'status',
        'retry_count',
        'error_message',
        'records_processed',
        'synced_at',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'retry_count' => 'integer',
            'records_processed' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'device_id');
    }

    public function scopePending(Builder $query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFailed(Builder $query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeSynchronized(Builder $query)
    {
        return $query->where('status', 'synchronized');
    }
}
