<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class AttendanceEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'class_id',
        'academic_year_id',
        'recorded_by',
        'type',
        'event_at',
        'dismissal_reason',
        'granted_by',
        'notes',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'event_at' => 'datetime',
        ];
    }

    public function isEarlyDismissal(): bool
    {
        return $this->type === 'early_dismissal';
    }

    public function isIncident(): bool
    {
        return in_array($this->type, ['left_without_permission', 'other_incident']);
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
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

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeOfType(Builder $query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOnDate(Builder $query, $date)
    {
        return $query->whereDate('event_at', $date);
    }

    public function scopeForStudent(Builder $query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeEarlyDismissals(Builder $query)
    {
        return $query->where('type', 'early_dismissal');
    }

    public function scopeIncidents(Builder $query)
    {
        return $query->whereIn('type', ['left_without_permission', 'other_incident']);
    }
}
