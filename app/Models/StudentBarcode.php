<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class StudentBarcode extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'barcode_value',
        'is_active',
        'reason',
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

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function scopeActive(Builder $query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByValue(Builder $query, $value)
    {
        return $query->where('barcode_value', $value);
    }
}
