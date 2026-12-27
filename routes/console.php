<?php

use App\Jobs\DailyDatabaseBackupJob;
use App\Jobs\ProcessAutomaticAbsenceJob;
use App\Models\SchoolCalendar;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// auto absen setiap hari pukul 12:00
Schedule::job(new ProcessAutomaticAbsenceJob())
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->when(function () {
        $setting = SchoolSetting::getActive();
        $now = now('Asia/Jakarta');
        $today = $now->toDateString();

        return $setting
            && $now->format('H:i:s') >= $setting->attendance_closing_time->format('H:i:s')
            && SchoolCalendar::checkIsSchoolDay($today)
            && ! Cache::has("auto-absence:{$today}");
    });

// daily backup: setiap hari pukul 01:00
Schedule::job(new DailyDatabaseBackupJob())
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->onSuccess(function () {
        Log::info('Scheduled daily backup dispatched successfully.');
    })
    ->onFailure(function () {
        Log::error('Scheduled daily backup dispatch failed.');
    });

// cleanup backup lama sesuai retensi 30 hari
Schedule::command('backup:clean')
    ->dailyAt('01:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
