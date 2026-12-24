<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentClassPlacement;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;

class StudentPlacementService
{
    public function placeStudent($studentId, $classId, $academicYearId, $startDate, $reason = null)
    {
        return DB::transaction(function () use ($studentId, $classId, $academicYearId, $startDate, $reason) {
            // cek apakah sudah ada placement aktif
            $existingActive = StudentClassPlacement::active()
                ->where('student_id', $studentId)
                ->exists();

            if ($existingActive) {
                throw new DomainException('Siswa sudah memiliki penempatan kelas aktif. Gunakan endpoint transfer untuk memindahkan.');
            }

            $placement = StudentClassPlacement::create([
                'student_id' => $studentId,
                'class_id' => $classId,
                'academic_year_id' => $academicYearId,
                'start_date' => $startDate,
                'end_date' => null,
                'reason' => $reason ?? 'initial_placement',
            ]);

            activity()
                ->performedOn($placement)
                ->withProperties(['attributes' => $placement->toArray()])
                ->log('Student placed in class');

            return $placement->load([
                'student',
                'classGroup.gradeLevel',
                'classGroup.major',
                'academicYear'
            ]);
        });
    }

    public function transferStudent($studentId, $newClassId, $academicYearId, $effectiveDate, $reason = null)
    {
        return DB::transaction(function () use ($studentId, $newClassId, $academicYearId, $effectiveDate, $reason) {

            // cari placement aktif saat ini
            $currentPlacement = StudentClassPlacement::active()
                ->where('student_id', $studentId)
                ->first();

            if (!$currentPlacement) {
                throw new DomainException('Siswa tidak memiliki penempatan kelas aktif untuk ditransfer.');
            }

            // effective date harus >= start_date placement lama
            if ($effectiveDate < $currentPlacement->start_date->toDateString()) {
                throw new DomainException('Tanggal efektif transfer tidak boleh sebelum tanggal mulai penempatan saat ini.');
            }

            // tidak boleh transfer ke kelas yg sama
            if ((int) $currentPlacement->class_id === (int) $newClassId) {
                throw new DomainException('Kelas tujuan transfer sama dengan kelas saat ini.');
            }

            $endDate = Carbon::parse($effectiveDate)->subDay()->toDateString();
            $currentPlacement->update([
                'end_date' => $endDate,
                'reason' => $currentPlacement->reason,
            ]);

            $newPlacement = StudentClassPlacement::create([
                'student_id' => $studentId,
                'class_id' => $newClassId,
                'academic_year_id' => $academicYearId,
                'start_date' => $effectiveDate,
                'end_date' => null,
                'reason' => $reason ?? 'mid_year_transfer',
            ]);

            activity()
                ->performedOn($newPlacement)
                ->withProperties([
                    'previous_class_id' => $currentPlacement->class_id,
                    'new_class_id' => $newClassId,
                    'effective_date' => $effectiveDate,
                    'old_placement_closed_at' => $endDate,
                ])
                ->log('Student transferred to new class');

            return $newPlacement->load([
                'student',
                'classGroup.gradeLevel',
                'classGroup.major',
                'academicYear'
            ]);
        });
    }

    public function previewBulkPromotion($items)
    {
        $studentIds = collect($items)->pluck('student_id')->filter()->unique()->values();
        $classIds = collect($items)->pluck('destination_class_id')->filter()->unique()->values();

        $students = Student::with([
            'currentClassPlacement.classGroup.gradeLevel',
            'currentClassPlacement.classGroup.major',
        ])
            ->whereIn('id', $studentIds)
            ->get()
            ->keyBy('id');

        $classes = $classIds->isNotEmpty()
            ? ClassGroup::with(['gradeLevel', 'major'])
            ->whereIn('id', $classIds)
            ->get()
            ->keyBy('id')
            : collect();

        $preview = [];

        foreach ($items as $item) {
            $student = $students->get($item['student_id']);

            if (!$student) {
                $preview[] = [
                    'student_id' => $item['student_id'],
                    'status' => 'error',
                    'message' => 'Siswa tidak ditemukan.',
                ];
                continue;
            }

            $currentClass = $student->currentClassPlacement?->classGroup?->display_name ?? '-';
            $destinationClass = null;

            if (!empty($item['destination_class_id'])) {
                $destinationClass = $classes->get($item['destination_class_id'])?->display_name ?? '-';
            }

            $preview[] = [
                'student_id' => $student->id,
                'student_name' => $student->full_name,
                'nis' => $student->nis,
                'current_class' => $currentClass,
                'outcome' => $item['outcome'],
                'destination_class' => $destinationClass,
                'status' => 'valid',
            ];
        }

        return $preview;
    }

    public function confirmBulkPromotion($items, $newAcademicYearId)
    {
        $results = ['success' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($items as $item) {
            try {
                DB::transaction(function () use ($item, $newAcademicYearId) {
                    $student = Student::find($item['student_id']);

                    if (! $student) {
                        throw new DomainException("Student ID {$item['student_id']} not found.");
                    }

                    match ($item['outcome']) {
                        'promoted', 'retained' => $this->processPromotionOrRetention($student, $item, $newAcademicYearId),
                        'graduated', 'withdrawn' => $this->processGraduationOrWithdrawal($student),
                        default => throw new DomainException("Outcome '{$item['outcome']}' tidak valid."),
                    };
                });

                $results['success']++;
            } catch (Throwable $e) {
                $results['errors'][] = "Student {$item['student_id']}: " . $e->getMessage();
            }
        }

        activity()
            ->withProperties([
                'new_academic_year_id' => $newAcademicYearId,
                'total_items' => count($items),
                'success' => $results['success'],
                'errors_count' => count($results['errors']),
            ])
            ->log('Bulk promotion confirmed');

        return $results;
    }

    private function processPromotionOrRetention($student, $item, $newAcademicYearId)
    {
        if (empty($item['destination_class_id'])) {
            throw new DomainException('Destination class wajib diisi untuk outcome promoted/retained.');
        }

        // tutup placement lama jika masih aktif
        $currentPlacement = StudentClassPlacement::active()
            ->where('student_id', $student->id)
            ->first();

        $today = Carbon::now('Asia/Jakarta');

        if ($currentPlacement) {
            $currentPlacement->update(['end_date' => $today->copy()->subDay()->toDateString()]);
        }

        // Buat placement baru di tahun ajaran baru
        StudentClassPlacement::create([
            'student_id' => $student->id,
            'class_id' => $item['destination_class_id'],
            'academic_year_id' => $newAcademicYearId,
            'start_date' => $today->toDateString(),
            'end_date' => null,
            'reason' => $item['outcome'],
        ]);
    }

    private function processGraduationOrWithdrawal(Student $student)
    {
        // tutup placement aktif
        $currentPlacement = StudentClassPlacement::active()
            ->where('student_id', $student->id)
            ->first();

        if ($currentPlacement) {
            $currentPlacement->update(['end_date' => Carbon::now('Asia/Jakarta')->toDateString()]);
        }

        // deactivate student
        $student->update(['is_active' => false]);

        // nonaktifkan barcode aktif
        $student->activeBarcode()?->update(['is_active' => false]);
    }
}
