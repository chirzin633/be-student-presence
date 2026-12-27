<?php

namespace App\Jobs;

use App\Models\AttendanceRecord;
use App\Models\SchoolCalendar;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessAutomaticAbsenceJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public int $tries = 3;

    public int $backoff = 60;

    public int $uniqueFor = 600; // cegah job menumpuk di antrean

    public function uniqueId(): string
    {
        return $this->targetDate ?? now('Asia/Jakarta')->toDateString();
    }

    public function __construct(private $targetDate = null) {}

    public function handle(): void
    {
        $today = $this->targetDate ?? Carbon::now('Asia/Jakarta')->toDateString();

        // skip jika bukan hari sekolah
        if (!SchoolCalendar::checkIsSchoolDay($today)) {
            Log::info("Auto-absence skipped: {$today} is not a school day.");
            return;
        }

        $createdCount = 0;
        $skippedCount = 0;

        Student::where('is_active', true)
            ->whereHas('classPlacements', function ($q) use ($today) {
                $q->effectiveOn($today);
            })
            ->whereDoesntHave('attendanceRecords', function ($q) use ($today) {
                $q->onDate($today);
            })
            ->with(['classPlacements' => function ($q) use ($today) {
                $q->effectiveOn($today)
                    ->latest('start_date');
            }])
            ->chunkById(100, function ($students) use ($today, &$createdCount, &$skippedCount) {
                foreach ($students as $student) {
                    $placement = $student->classPlacements->first();

                    if (! $placement) {
                        $skippedCount++;
                        continue;
                    }

                    try {
                        AttendanceRecord::create([
                            'student_id' => $student->id,
                            'class_id' => $placement->class_id,
                            'academic_year_id' => $placement->academic_year_id,
                            'device_id' => null,
                            'attendance_date' => $today,
                            'attendance_status' => 'absent',
                            'arrival_status' => 'na',
                            'scanned_at' => null,
                            'synced_at' => null,
                            'notes' => 'Auto-generated absence by scheduled job',
                        ]);
                        $createdCount++;
                    } catch (UniqueConstraintViolationException) {
                        $skippedCount++;
                    }
                }
            });

        Cache::put("auto-absence:{$today}", true, now()->addDays(2));

        Log::info("Auto-absence completed for {$today}: {$createdCount} created, {$skippedCount} skipped.");
    }

    public function failed(?Throwable $exception)
    {
        Log::error('Auto-absence job failed permanently.', [
            'date' => $this->targetDate ?? Carbon::now('Asia/Jakarta')->toDateString(),
            'error' => $exception?->getMessage(),
        ]);
    }
}
