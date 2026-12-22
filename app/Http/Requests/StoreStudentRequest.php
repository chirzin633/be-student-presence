<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StoreStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nis' => ['required', 'string', 'max:50', Rule::unique('students', 'nis')],
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'barcode_value' => ['required', 'string', 'max:100', Rule::unique('student_barcodes', 'barcode_value')],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'nis.unique' => 'NIS sudah terdaftar.',
            'barcode_value.unique' => 'Barcode sudah digunakan.',
            'gender.in' => 'Gender harus L atau P.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.'
        ];
    }
}
