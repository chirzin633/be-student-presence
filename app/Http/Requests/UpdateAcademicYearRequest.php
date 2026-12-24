<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAcademicYearRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:50'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $academicYear = $this->route('academicYear');
            $startDate = $this->input('start_date', $academicYear?->start_date?->toDateString());
            $endDate = $this->input('end_date', $academicYear?->end_date?->toDateString());

            if ($startDate && $endDate && $endDate <= $startDate) {
                $validator->errors()->add('end_date', 'Tanggal selesai harus setelah tanggal mulai.');
            }
        });
    }
}
