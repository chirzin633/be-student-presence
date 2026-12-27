<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentBarcode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentService
{
    public function __construct(private BarcodeService $barcodeService) {}

    public function listStudents($filters)
    {
        $query = Student::with(['activeBarcode', 'currentClassPlacement.classGroup.gradeLevel', 'currentClassPlacement.classGroup.major']);

        // search by name, NIS, or barcode
        if (!empty($filters['search'])) {
            $search = addcslashes(trim((string) $filters['search']), '%_\\');

            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhereHas('activeBarcode', function ($bq) use ($search) {
                        $bq->where('barcode_value', 'like', "%{$search}%");
                    });
            });
        }

        // filter by status
        if (isset($filters['is_active'])) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        // filter by class
        if (!empty($filters['class_id'])) {
            $query->whereHas('currentClassPlacement', function ($q) use ($filters) {
                $q->where('class_id', $filters['class_id']);
            });
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->latest('created_at')->paginate($perPage);
    }


    // buat siswa baru beserta barcode awal
    public function createStudent($data)
    {

        $photoPath = null;

        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            $photoPath = $data['photo']->store('students/photos', 'public');
        }

        try {
            return DB::transaction(function () use ($data, $photoPath) {
                $student = Student::create([
                    'nis' => $data['nis'],
                    'full_name' => $data['full_name'],
                    'gender' => $data['gender'],
                    'place_of_birth' => $data['place_of_birth'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'address' => $data['address'] ?? null,
                    'photo_path' => $photoPath,
                    'is_active' => true,
                ]);

                // generate barcode awal
                if (!empty($data['barcode_value'])) {
                    StudentBarcode::create([
                        'student_id' => $student->id,
                        'barcode_value' => $data['barcode_value'],
                        'is_active' => true,
                        'reason' => 'initial',
                    ]);
                } else {
                    $this->barcodeService->createUniqueBarcode($student->id, 'initial');
                }

                activity()
                    ->performedOn($student)
                    ->withProperties(['attributes' => $student->toArray()])
                    ->log('Student created');

                return $student->load(['activeBarcode', 'currentClassPlacement.classGroup.gradeLevel', 'currentClassPlacement.classGroup.major']);
            });
        } catch (\Throwable $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $e;
        }
    }

    // update profil siswa
    public function updateStudent(Student $student, $data)
    {
        $oldPhotoPath = $student->photo_path;
        $newPhotoPath = null;

        if (isset($data['photo']) && $data['photo'] instanceof UploadedFile) {
            $newPhotoPath = $data['photo']->store('students/photos', 'public');
            $data['photo_path'] = $newPhotoPath;
        }

        try {
            $updatedStudent = DB::transaction(function () use ($student, $data) {
                $oldAttributes = $student->getOriginal();
                $student->update($data);

                $changes = $student->getChanges();

                activity()
                    ->performedOn($student)
                    ->withProperties([
                        'old' => Arr::only($oldAttributes, array_keys($changes)),
                        'attributes' => $changes,
                    ])
                    ->log('Student updated');

                return $student->fresh(['activeBarcode', 'currentClassPlacement.classGroup.gradeLevel', 'currentClassPlacement.classGroup.major']);
            });

            if ($newPhotoPath && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            return $updatedStudent;
        } catch (\Throwable $e) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $e;
        }
    }

    // nonaktifkan siswa tanpa menghapus data historis.
    public function deactivateStudent(Student $student)
    {
        DB::transaction(function () use ($student) {
            $student->update(['is_active' => false]);

            // nonaktifkan barcode aktif
            $student->activeBarcode()?->update(['is_active' => false]);

            activity()
                ->performedOn($student)
                ->log('Student deactivated');
        });
    }

    // aktifkan kembali siswa yang dinonaktifkan
    public function reactivateStudent(Student $student, $reactivateLastBarcode = false)
    {
        return DB::transaction(function () use ($student, $reactivateLastBarcode) {
            $student->update(['is_active' => true]);
            $reactivatedBarcode = null;

            if ($reactivateLastBarcode && !$student->activeBarcode()->exists()) {
                $lastBarcode = $student->barcodes()->latest('id')->first();

                if ($lastBarcode) {
                    $lastBarcode->update(['is_active' => true]);
                    $reactivatedBarcode = $lastBarcode->barcode_value;
                }
            }

            activity()
                ->performedOn($student)
                ->withProperties([
                    'reactivate_last_barcode' => $reactivateLastBarcode,
                    'barcode_value' => $reactivatedBarcode,
                ])
                ->log('Student reactivated');

            return $student->fresh([
                'activeBarcode',
                'currentClassPlacement.classGroup.gradeLevel',
                'currentClassPlacement.classGroup.major',
            ]);
        });
    }
}
