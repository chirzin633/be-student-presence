<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class StoreStudentContactRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:255'],
            'relationship' => ['required', 'string', 'max:100'],
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]{8,20}$/'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'full_name.required' => 'Nama kontak wajib diisi.',
            'relationship.required' => 'Hubungan dengan siswa wajib diisi.',
            'phone_number.regex' => 'Format nomor telepon tidak valid.',
        ];
    }
}
