<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignHomeroomRequest extends FormRequest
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
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'teacher')],
            'class_id' => ['required', Rule::exists('classes', 'id')->where('academic_year_id', $this->input('academic_year_id'))],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
        ];
    }
}
