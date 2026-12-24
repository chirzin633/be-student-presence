<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class PlaceStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isAdmin();
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'class_id' => ['required', Rule::exists('classes', 'id')->where('academic_year_id', $this->input('academic_year_id'))],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'start_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'class_id.exists' => 'Kelas tidak ditemukan pada tahun ajaran yang dipilih.'
        ];
    }
}
