<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Override;

class BulkPromotionConfirmRequest extends BulkPromotionPreviewRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'new_academic_year_id' => ['required', 'exists:academic_years,id'],
            'items.*.destination_class_id' => [
                'required_if:items.*.outcome,promoted,retained',
                'nullable',
                Rule::exists('classes', 'id')->where('academic_year_id', $this->input('new_academic_year_id')),
            ],
        ]);
    }

    #[Override]
    public function messages()
    {
        return array_merge(parent::messages(), [
            'new_academic_year_id.required' => 'Tahun ajaran baru wajib dipilih.',
            'items.*.destination_class_id.exists' => 'Kelas tujuan tidak ditemukan pada tahun ajaran baru yang dipilih.',
        ]);
    }
}
