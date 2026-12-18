<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class GradeLevel extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'sort_order',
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

    public function classes(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }
}
