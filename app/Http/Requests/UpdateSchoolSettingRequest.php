<?php

namespace App\Http\Requests;

use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class UpdateSchoolSettingRequest extends FormRequest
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
            'school_name' => ['sometimes', 'string', 'max:255'],
            'school_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'school_address' => ['nullable', 'string', 'max:1000'],
            'school_phone' => ['nullable', 'string', 'max:50'],
            'school_email' => ['nullable', 'email', 'max:255'],
            'school_days'   => ['sometimes', 'array', 'min:1'],
            'school_days.*' => ['integer', 'between:1,7', 'distinct'],
            'attendance_opening_time' => ['sometimes', 'date_format:H:i'],
            'on_time_deadline' => ['sometimes', 'date_format:H:i'],
            'attendance_closing_time' => ['sometimes', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'attendance_opening_time.date_format' => 'Format waktu harus HH:mm.',
            'on_time_deadline.date_format' => 'Format waktu harus HH:mm.',
            'attendance_closing_time.date_format' => 'Format waktu harus HH:mm.',
            'school_logo.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $current = SchoolSetting::getActive();

            $opening = $this->input('attendance_opening_time') ?? $current?->attendance_opening_time?->format('H:i');
            $deadline = $this->input('on_time_deadline') ?? $current?->on_time_deadline?->format('H:i');
            $closing = $this->input('attendance_closing_time') ?? $current?->attendance_closing_time?->format('H:i');

            if ($opening && $deadline && $opening >= $deadline) {
                $validator->errors()->add('on_time_deadline', 'Batas tepat waktu harus setelah waktu buka absensi.');
            }
            if ($deadline && $closing && $deadline >= $closing) {
                $validator->errors()->add('attendance_closing_time', 'Waktu tutup absensi harus setelah batas tepat waktu.');
            }
            if ($opening && $closing && $opening >= $closing) {
                $validator->errors()->add('attendance_closing_time', 'Waktu tutup absensi harus setelah waktu buka absensi.');
            }
        });
    }
}
