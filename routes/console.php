<?php

use App\Jobs\DailyDatabaseBackupJob;
use App\Jobs\ProcessAutomaticAbsenceJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// auto absen setiap hari pukul 12:00
Schedule::job(new ProcessAutomaticAbsenceJob())
    ->dailyAt('12:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->onSuccess(function () {
        Log::info('Scheduled auto-absence dispatched successfully.');
    })
    ->onFailure(function () {
        Log::error('Scheduled auto-absence dispatch failed.');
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
