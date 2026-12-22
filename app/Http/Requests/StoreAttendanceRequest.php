<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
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

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'barcode_value' => ['required', 'string'],
            'scanned_at' => ['required', 'date'],
            'transaction_uuid' => ['required', 'uuid'],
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
        ];
    }
}
