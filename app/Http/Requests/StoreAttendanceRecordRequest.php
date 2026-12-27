<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('is_active', true)],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'attendance_status' => ['required', Rule::in(['sick', 'permission'])],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
