<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class ReplaceBarcodeRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'reason.required' => 'Alasan penggantian barcode wajib diisi.',
            'reason.min' => 'Alasan penggantian minimal 3 karakter.',
        ];
    }
}
