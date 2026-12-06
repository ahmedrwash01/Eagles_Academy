<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ConfirmBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'coach_id' => ['required', 'integer', 'exists:coaches,id'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.date' => ['required', 'date'],
            'slots.*.start_time' => ['required', 'date_format:H:i'],
            'slots.*.pitch_id' => ['nullable', 'integer', 'exists:pitches,id'],
        ];
    }
}
