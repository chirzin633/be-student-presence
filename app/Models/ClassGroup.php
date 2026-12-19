<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class ClassGroup extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'classes';

    protected $fillable = [
        'academic_year_id',
        'grade_level_id',
        'major_id',
        'group_number',
        'is_active',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'is_active' => 'boolean'
        ];
    }
    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    public function getDisplayNameAttribute()
    {
        $grade = $this->gradeLevel?->name ?? '';
        $major = $this->major?->name ?? '';
        $group = $this->group_number ?? '';

        if (empty($major)) {
            return trim("{$grade} {$group}");
        }

        return trim("{$grade} {$major} {$group}");
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function studentClassPlacements(): HasMany
    {
        return $this->hasMany(StudentClassPlacement::class, 'class_id');
    }
}
