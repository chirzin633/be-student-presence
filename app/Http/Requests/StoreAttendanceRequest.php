<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StoreAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'barcode_value' => ['required', 'string'],
            'scanned_at' => ['required', 'date', Rule::when($this->boolean('is_offline_sync'), [
                'before_or_equal:+5 minutes',
                'after_or_equal:-7 days',
            ])],
            'transaction_uuid' => ['required', 'uuid'],
            'is_offline_sync' => ['sometimes', 'boolean'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'barcode_value.required' => 'Barcode wajib diisi.',
            'scanned_at.required' => 'Waktu scan wajib diisi.',
            'scanned_at.date' => 'Format waktu scan tidak valid.',
            'transaction_uuid.required' => 'Transaction UUID wajib diisi.',
            'transaction_uuid.uuid' => 'Format transaction UUID tidak valid.',
            'scanned_at.before_or_equal' => 'Waktu scan berada di masa depan. Periksa jam perangkat.',
            'scanned_at.after_or_equal' => 'Scan offline sudah lebih dari 7 hari dan tidak dapat disinkronkan.',
        ];
    }
}
