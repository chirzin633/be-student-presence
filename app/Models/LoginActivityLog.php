<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class LoginActivityLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'email',
        'activity_type',
        'is_successful',
        'ip_address',
        'user_agent',
        'logged_at',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'is_successful' => 'boolean',
            'logged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeSuccessful(Builder $query)
    {
        return $query->where('is_successful', true);
    }

    public function scopeFailed(Builder $query)
    {
        return $query->where('is_successful', false);
    }

    public function scopeOfType(Builder $query, $type)
    {
        return $query->where('activity_type', $type);
    }
}
