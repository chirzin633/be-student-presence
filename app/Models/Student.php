<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class Student extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'nis',
        'full_name',
        'gender',
        'place_of_birth',
        'date_of_birth',
        'address',
        'photo_path',
        'is_active',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(StudentBarcode::class);
    }

    public function activeBarcode(): HasOne
    {
        return $this->hasOne(StudentBarcode::class)->where('is_active', true);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(StudentContact::class);
    }

    public function classPlacements(): HasMany
    {
        return $this->hasMany(StudentClassPlacement::class);
    }

    public function currentClassPlacement(): HasOne
    {
        return $this->hasOne(StudentClassPlacement::class)
            ->whereNull('end_date')
            ->latest('start_date');
    }
}
