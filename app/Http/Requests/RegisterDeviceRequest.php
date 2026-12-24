<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class RegisterDeviceRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'device_code' => ['nullable', 'string', 'max:50', 'unique:attendance_devices,device_code'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'name.required' => 'Nama perangkat wajib diisi.',
            'device_code.unique' => 'Kode perangkat sudah digunakan.',
        ];
    }
}
