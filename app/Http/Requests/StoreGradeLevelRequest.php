<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StoreGradeLevelRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:50', Rule::unique('grade_levels', 'name')],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:255'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'name.required' => 'Nama tingkatan wajib diisi.',
            'name.unique' => 'Nama tingkatan sudah ada.',
        ];
    }
}
