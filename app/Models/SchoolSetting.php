<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class SchoolSetting extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'school_name',
        'school_logo_path',
        'school_address',
        'school_phone',
        'school_email',
        'school_days',
        'attendance_opening_time',
        'on_time_deadline',
        'attendance_closing_time',
        'notes',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'attendance_opening_time' => 'datetime:H:i:s',
            'on_time_deadline' => 'datetime:H:i:s',
            'attendance_closing_time' => 'datetime:H:i:s',
            'school_days' => 'array',
        ];
    }

    public static function getActive(): ?self
    {
        return static::first();
    }

    public const DEFAULT_SCHOOL_DAYS = [1, 2, 3, 4, 5]; // [1..6] jika sekolah 6 hari

    public function schoolDays()
    {
        return array_map('intval', $this->school_days ?? self::DEFAULT_SCHOOL_DAYS);
    }

    public function isAttendanceOpenNow()
    {
        $now = now()->setTimezone('Asia/Jakarta');
        $open = $now->copy()->setTimeFromTimeString($this->attendance_opening_time instanceof Carbon ? $this->attendance_opening_time->format('H:i:s') : $this->attendance_opening_time);
        $close = $now->copy()->setTimeFromTimeString($this->attendance_closing_time instanceof Carbon ? $this->attendance_closing_time->format('H:i:s') : $this->attendance_closing_time);

        return $now->between($open, $close);
    }

    public function determineArrivalStatus(string $scanTime): string
    {
        $scan = Carbon::parse($scanTime)->setTimezone('Asia/Jakarta');
        $deadline = $scan->copy()->setTimeFromTimeString($this->on_time_deadline instanceof Carbon ? $this->on_time_deadline->format('H:i:s') : $this->on_time_deadline);
        $opening = $scan->copy()->setTimeFromTimeString($this->attendance_opening_time instanceof Carbon ? $this->attendance_opening_time->format('H:i:s') : $this->attendance_opening_time);
        $closing = $scan->copy()->setTimeFromTimeString($this->attendance_closing_time instanceof Carbon ? $this->attendance_closing_time->format('H:i:s') : $this->attendance_closing_time);

        if ($scan->lessThan($opening)) {
            return 'not_open';
        }

        if ($scan->greaterThanOrEqualTo($closing)) {
            return 'closed';
        }

        if ($scan->lessThanOrEqualTo($deadline)) {
            return 'on_time';
        }

        return 'late';
    }
}
