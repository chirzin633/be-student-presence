<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StoreAttendanceEventRequest extends FormRequest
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
            'student_id' => ['required', 'exists:students,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'type' => ['required', Rule::in(['early_dismissal', 'left_without_permission', 'other_incident'])],
            'event_at' => ['required', 'date'],
            'dismissal_reason' => [
                'required_if:type,early_dismissal',
                'nullable',
                Rule::in(['sick', 'permission']),
            ],
            'granted_by' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'type.required' => 'Tipe event wajib dipilih.',
            'type.in' => 'Tipe event tidak valid.',
            'dismissal_reason.required_if' => 'Alasan pulang awal wajib diisi.',
            'dismissal_reason.in' => 'Alasan pulang awal harus sick atau permission.',
            'event_at.required' => 'Waktu kejadian wajib diisi.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $type = $this->input('type');
            $reason = $this->input('dismissal_reason');

            if (in_array($type, ['left_without_permission', 'other_incident']) && !empty($reason)) {
                $validator->errors()->add('dismissal_reason', 'Insiden tidak memerlukan alasan pulang awal.');
            }
        });
    }
}
