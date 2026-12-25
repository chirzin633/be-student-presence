<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolCalendarRequest extends FormRequest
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
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
            'category' => ['sometimes', Rule::in([
                'national_holiday',
                'collective_leave',
                'school_holiday',
                'school_activity',
                'special_holiday',
            ])],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $entry = $this->route('schoolCalendar');

            $startDate = $this->input('start_date') ?? $entry?->start_date?->toDateString();
            $endDate = $this->input('end_date') ?? $entry?->end_date?->toDateString();

            if ($startDate && $endDate && $endDate < $startDate) {
                $validator->errors()->add('end_date', 'Tanggal selesai harus sama atau setelah tanggal mulai.');
            }
        });
    }
}
