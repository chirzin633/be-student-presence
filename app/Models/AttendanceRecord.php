<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class AttendanceRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'class_id',
        'academic_year_id',
        'device_id',
        'attendance_date',
        'attendance_status',
        'arrival_status',
        'scanned_at',
        'synced_at',
        'transaction_uuid',
        'notes',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'attendance_date' => 'date',
            'scanned_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function isPresent(): bool
    {
        return $this->attendance_status === 'present';
    }

    public function isProtectedFromAutoAbsence(): bool
    {
        return in_array($this->attendance_status, ['sick', 'permission']);
    }

    // Cek apakah record ini berasal dari sinkronisasi offline.
    public function isOfflineSync(): bool
    {
        return $this->synced_at !== null && $this->transaction_uuid !== null;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'device_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }


    public function scopeOnDate(Builder $query, $date)
    {
        return $query->where('attendance_date', $date);
    }

    public function scopeWithStatus(Builder $query, $status)
    {
        return $query->where('attendance_status', $status);
    }

    public function scopeByTransactionUuid(Builder $query, $uuid)
    {
        return $query->where('transaction_uuid', $uuid);
    }
}
