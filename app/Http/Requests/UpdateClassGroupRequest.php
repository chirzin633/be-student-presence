<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassGroupRequest extends FormRequest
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

        $classId = $this->route('classGroup')?->id;

        return [
            'academic_year_id' => ['sometimes', 'exists:academic_years,id'],
            'grade_level_id' => ['sometimes', 'exists:grade_levels,id'],
            'major_id' => ['nullable', 'exists:majors,id'],
            'group_number' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('classes', 'group_number')
                    ->where('academic_year_id', $this->input('academic_year_id', $this->route('classGroup')?->academic_year_id))
                    ->where('grade_level_id', $this->input('grade_level_id', $this->route('classGroup')?->grade_level_id))
                    ->where('major_id', $this->input('major_id', $this->route('classGroup')?->major_id))
                    ->ignore($classId),
            ],
        ];
    }
}
