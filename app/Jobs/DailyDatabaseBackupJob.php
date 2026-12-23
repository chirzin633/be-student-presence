<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class DailyDatabaseBackupJob implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, SerializesModels;

    public int $timeout = 500;
    public int $tries = 1;

    public function handle(): void
    {
        Log::info('Daily database backup started.');

        $exitCode = Artisan::call('backup:run', [
            '--only-db' => true,
            '--disable-notification' => false
        ]);

        if ($exitCode !== 0) {
            $output = Artisan::output();

            Log::error('Daily database backup failed.', [
                'exit_code' => $exitCode,
                'output' => Artisan::output()
            ]);

            throw new RuntimeException("Backup command exited with code {$exitCode}: {$output}");
        } else {
            Log::info('Daily database backup completed successfully.');
        }
    }

    public function failed(?Throwable $exception)
    {
        Log::error('Daily database backup job failed.', [
            'error' => $exception?->getMessage()
        ]);
    }
}
