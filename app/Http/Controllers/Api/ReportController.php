<?php

namespace App\Http\Controllers\Api;

use App\Exports\AttendanceExport;
use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function dailyRecap(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $data = $this->reportService->dailyRecap(
            $request->user(),
            $validated['date'] ?? now('Asia/Jakarta')->toDateString()
        );

        return response()->json(['data' => $data]);
    }

    public function monthlyRecap(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $data = $this->reportService->monthlyRecap(
            $request->user(),
            $validated['month'] ?? now('Asia/Jakarta')->format('Y-m')
        );

        return response()->json(['data' => $data]);
    }

    public function studentReport(Request $request, $studentId)
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
        ]);

        $data = $this->reportService->studentReport(
            $request->user(),
            $studentId,
            $filters
        );

        return response()->json(['data' => $data]);
    }

    public function lateReport(Request $request)
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
        ]);

        $data = $this->reportService->lateReport(
            $request->user(),
            $filters
        );

        return response()->json(['data' => $data]);
    }

    public function exportExcel(Request $request)
    {
        $filters = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'attendance_status' => ['nullable', Rule::in(['present', 'absent', 'sick', 'permission'])],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
        ]);

        $records = $this->reportService->buildAttendanceQuery(
            $request->user(),
            $filters
        )->get()->map(fn($r) => [
            'date' => $r->attendance_date->toDateString(),
            'nis' => $r->student?->nis,
            'student_name' => $r->student?->full_name,
            'class_name' => $r->classGroup?->display_name,
            'academic_year' => $r->academicYear?->name,
            'attendance_status' => $r->attendance_status,
            'arrival_status' => $r->arrival_status,
            'scanned_at' => $r->scanned_at?->setTimezone('Asia/Jakarta')->format('H:i:s'),
        ]);

        $filename = 'laporan-absensi-' . now('Asia/Jakarta')->format('Y-m-d-His') . '.xlsx';

        return Excel::download(new AttendanceExport($records), $filename);
    }

    public function exportPdf(Request $request)
    {
        $filters = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'attendance_status' => ['nullable', Rule::in(['present', 'absent', 'sick', 'permission'])],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
        ]);

        $records = $this->reportService->buildAttendanceQuery(
            $request->user(),
            $filters
        )->get()->map(fn($r) => [
            'date' => $r->attendance_date->toDateString(),
            'nis' => $r->student?->nis,
            'student_name' => $r->student?->full_name,
            'class_name' => $r->classGroup?->display_name,
            'attendance_status' => $r->attendance_status,
            'arrival_status' => $r->arrival_status,
            'scanned_at' => $r->scanned_at?->setTimezone('Asia/Jakarta')->format('H:i:s'),
        ]);

        $setting = SchoolSetting::getActive();
        $filename = 'laporan-absensi-' . now('Asia/Jakarta')->format('Y-m-d-His') . '.pdf';

        $pdf = Pdf::loadView('reports.attendance', [
            'title' => 'Laporan Absensi',
            'schoolName' => $setting?->school_name ?? 'Sekolah',
            'generatedAt' => now('Asia/Jakarta')->format('d M Y H:i WIB'),
            'records' => $records,
        ]);

        return $pdf->download($filename);
    }
}
