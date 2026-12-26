<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StoreClassGroupRequest extends FormRequest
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
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'grade_level_id' => ['required', 'exists:grade_levels,id'],
            'major_id' => ['nullable', 'exists:majors,id'],
            'group_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('classes', 'group_number')
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->where('grade_level_id', $this->input('grade_level_id'))
                    ->where('major_id', $this->input('major_id')),
            ],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'academic_year_id.required' => 'Tahun ajaran wajib dipilih.',
            'grade_level_id.required' => 'Tingkatan wajib dipilih.',
            'group_number.required' => 'Nomor kelompok kelas wajib diisi.',
            'group_number.unique' => 'Kelas dengan kombinasi tahun ajaran, tingkatan, jurusan, dan nomor kelompok yang sama sudah ada.',
        ];
    }
}
