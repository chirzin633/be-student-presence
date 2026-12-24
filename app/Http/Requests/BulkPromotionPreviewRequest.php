<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class BulkPromotionPreviewRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'items.*.outcome' => ['required', Rule::in(['promoted', 'retained', 'graduated', 'withdrawn'])],
            'items.*.destination_class_id' => ['required_if:items.*.outcome,promoted,retained', 'nullable', 'exists:classes,id'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'items.required' => 'Daftar siswa untuk promosi wajib diisi.',
            'items.min' => 'Minimal 1 siswa harus dipilih.',
            'items.*.outcome.in' => 'Outcome harus salah satu: promoted, retained, graduated, withdrawn.',
            'items.*.destination_class_id.required_if' => 'Kelas tujuan wajib diisi untuk outcome promoted/retained.',
            'items.*.destination_class_id.exists' => 'Kelas tujuan tidak ditemukan.',
        ];
    }
}
