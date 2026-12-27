<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Services\BarcodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class StudentCardController extends Controller
{
    public function __construct(private BarcodeService $barcodeService) {}

    public function individual(Student $student)
    {
        abort_unless($student->isActive(), 422, 'Siswa tidak aktif.');

        $studentData = $this->prepareStudentData($student);
        $setting = SchoolSetting::getActive();

        $filename = 'kartu-pelajar-' . $student->nis . '.pdf';

        return Pdf::loadView('student-card', [
            'students' => [$studentData],
            'schoolName' => $setting?->school_name ?? 'Sekolah',
            'schoolLogoPath' => $setting?->school_logo_path,
            'generatedAt' => now()->setTimezone('Asia/Jakarta')->format('d M Y H:i WIB'),
        ])->download($filename);
    }

    public function bulkByClass(Request $request)
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
        ]);

        $students = Student::where('is_active', true)
            ->whereHas('currentClassPlacement', function ($q) use ($validated) {
                $q->where('class_id', $validated['class_id']);
            })
            ->with(['activeBarcode', 'currentClassPlacement.classGroup', 'currentClassPlacement.academicYear'])
            ->orderBy('full_name')
            ->get();

        abort_if($students->isEmpty(), 404, 'Tidak ada siswa aktif di kelas tersebut.');

        $studentsData = $students->map(fn($s) => $this->prepareStudentData($s))->values();
        $setting = SchoolSetting::getActive();

        $className = $students->first()?->currentClassPlacement?->classGroup?->display_name ?? 'kelas';
        $filename = 'kartu-pelajar-' . Str::slug($className) . '.pdf';

        return Pdf::loadView('student-card', [
            'students' => $studentsData,
            'schoolName' => $setting?->school_name ?? 'Sekolah',
            'schoolLogoPath' => $setting?->school_logo_path,
            'generatedAt' => now()->setTimezone('Asia/Jakarta')->format('d M Y H:i WIB'),
        ])->download($filename);
    }

    public function allActive()
    {
        $students = Student::where('is_active', true)
            ->with(['activeBarcode', 'currentClassPlacement.classGroup', 'currentClassPlacement.academicYear'])
            ->orderBy('full_name')
            ->get();

        abort_if($students->isEmpty(), 404, 'Tidak ada siswa aktif.');

        $studentsData = $students->map(fn($s) => $this->prepareStudentData($s))->values();
        $setting = SchoolSetting::getActive();

        $filename = 'kartu-pelajar-semua-siswa.pdf';

        return Pdf::loadView('student-card', [
            'students' => $studentsData,
            'schoolName' => $setting?->school_name ?? 'Sekolah',
            'schoolLogoPath' => $setting?->school_logo_path,
            'generatedAt' => now()->setTimezone('Asia/Jakarta')->format('d M Y H:i WIB'),
        ])->download($filename);
    }

    private function prepareStudentData(Student $student)
    {
        $barcodeImage = null;
        $barcodeValue = $student->activeBarcode?->barcode_value;

        if ($barcodeValue) {
            try {
                $rawImage = $this->barcodeService->generateBarcodeImage($barcodeValue);
                $barcodeImage = 'data:image/png;base64,' . base64_encode($rawImage);
            } catch (Throwable) {
                $barcodeImage = null;
            }
        }

        return [
            'full_name' => $student->full_name,
            'nis' => $student->nis,
            'photo_path' => $student->photo_path,
            'class_name' => $student->currentClassPlacement?->classGroup?->display_name,
            'academic_year' => $student->currentClassPlacement?->academicYear?->name,
            'barcode_value' => $barcodeValue,
            'barcode_image' => $barcodeImage,
        ];
    }
}
