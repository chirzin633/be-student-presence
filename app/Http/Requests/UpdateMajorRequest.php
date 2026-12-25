<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMajorRequest extends FormRequest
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
        $majorId = $this->route('major')?->id;

        return [
            'name' => ['sometimes', 'string', 'max:50', Rule::unique('majors', 'name')->ignore($majorId)],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:255'],
        ];
    }
}
