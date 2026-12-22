<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StoreAttendanceCorrectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'new_attendance_status' => ['required', Rule::in(['present', 'sick', 'permission', 'absent'])],
            'new_arrival_status' => [
                'nullable',
                Rule::requiredIf(fn() => $this->input('new_attendance_status') === 'present'),
                Rule::when(
                    $this->input('new_attendance_status') === 'present',
                    [Rule::in(['on_time', 'late'])],
                    [Rule::in(['na'])]
                ),
            ],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'new_attendance_status.required' => 'Status absensi baru wajib dipilih.',
            'new_attendance_status.in' => 'Status absensi tidak valid.',
            'new_arrival_status.required' => 'Status kedatangan wajib dipilih jika status absensi adalah hadir.',
            'new_arrival_status.in' => 'Status kedatangan tidak valid.',
            'reason.required' => 'Alasan koreksi wajib diisi.',
            'reason.min' => 'Alasan koreksi minimal 3 karakter.',
            'reason.max' => 'Alasan koreksi maksimal 500 karakter.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
