<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class AttendanceCorrection extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'attendance_record_id',
        'corrected_by',
        'previous_attendance_status',
        'new_attendance_status',
        'previous_arrival_status',
        'new_arrival_status',
        'reason',
        'notes',
        'corrected_at',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'corrected_at' => 'datetime',
        ];
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function changesAttendanceStatus(): bool
    {
        return $this->previous_attendance_status !== $this->new_attendance_status;
    }

    public function changesArrivalStatus(): bool
    {
        return $this->previous_arrival_status !== $this->new_arrival_status;
    }

    public function scopeForRecord(Builder $query, $attendanceRecordId)
    {
        return $query->where('attendance_record_id', $attendanceRecordId)
            ->latest('corrected_at');
    }

    public function scopeByCorrector(Builder $query, $userId)
    {
        return $query->where('corrected_by', $userId);
    }
}
