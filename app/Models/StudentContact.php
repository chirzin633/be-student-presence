<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class StudentContact extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'full_name',
        'relationship',
        'phone_number',
        'is_primary',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function isPrimary(): bool
    {
        return $this->is_primary === true;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function scopePrimary(Builder $query)
    {
        return $query->where('is_primary', true);
    }
}
