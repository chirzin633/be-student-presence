<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradeLevelRequest extends FormRequest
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
        $gradeId = $this->route('gradeLevel')?->id;

        return [
            'name' => ['sometimes', 'string', 'max:50', Rule::unique('grade_levels', 'name')->ignore($gradeId)],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:255'],
        ];
    }
}
