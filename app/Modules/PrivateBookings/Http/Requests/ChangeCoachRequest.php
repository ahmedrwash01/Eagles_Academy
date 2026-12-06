<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ChangeCoachRequest extends FormRequest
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
        ];
    }
}
