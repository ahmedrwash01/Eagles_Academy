<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Requests;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StorePrivateBookingRequest extends FormRequest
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
            'player_id' => ['required', 'integer', 'exists:players,id'],
            'package_id' => ['required', 'integer', 'exists:private_packages,id'],
            'focus' => ['required', Rule::enum(BookingFocus::class)],
            'preferred_coach_id' => ['nullable', 'integer', 'exists:coaches,id'],
            'preferred_days' => ['nullable', 'array'],
            'preferred_days.*' => ['integer', 'between:0,6'],
            'preferred_after_time' => ['nullable', 'date_format:H:i'],
            'preferred_notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }
}
