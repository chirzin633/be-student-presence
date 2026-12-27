<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class SchoolCalendar extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'school_calendar';

    protected $fillable = [
        'start_date',
        'end_date',
        'category',
        'title',
        'description',
        'is_school_day',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_school_day' => 'boolean',
        ];
    }

    public function isSchoolDay(): bool
    {
        return $this->is_school_day === true;
    }

    // Scope untuk mencari entri kalender yang mencakup tanggal tertentu.
    public function scopeCoversDate(Builder $query, $date)
    {
        return $query->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date);
    }

    // Scope untuk mengambil hanya entri hari sekolah.
    public function scopeSchoolDays(Builder $query)
    {
        return $query->where('is_school_day', true);
    }

    // Scope untuk mengambil hanya entri bukan hari sekolah (libur).
    public function scopeNonSchoolDays(Builder $query)
    {
        return $query->where('is_school_day', false);
    }

    // Helper untuk cek apakah suatu tanggal adalah hari sekolah.
    public static function checkIsSchoolDay($date): bool
    {

        if (static::coversDate($date)->nonSchoolDays()->exists()) {
            return false;
        }

        $days = SchoolSetting::getActive()?->schoolDays() ?? SchoolSetting::DEFAULT_SCHOOL_DAYS;

        return in_array(Carbon::parse($date)->dayOfWeekIso, $days, true);
    }
}
