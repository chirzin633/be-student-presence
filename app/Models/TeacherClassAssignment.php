<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class TeacherClassAssignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'class_id',
        'academic_year_id',
        'is_active',
        'notes',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function scopeActive(Builder $query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForTeacher(Builder $query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForClass(Builder $query, $classId)
    {
        return $query->where('class_id', $classId);
    }

    public static function teacherHasActiveAssignment($userId, $classId)
    {
        return static::forTeacher($userId)
            ->forClass($classId)
            ->active()
            ->exists();
    }
}
