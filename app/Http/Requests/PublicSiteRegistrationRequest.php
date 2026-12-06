<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PublicSiteRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'player_name' => ['required', 'string', 'min:2', 'max:120'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'age' => ['nullable', 'integer', 'min:4', 'max:25'],
            'gender' => ['nullable', 'in:male,female'],
            'program' => ['nullable', 'string', 'max:120'],
            'guardian_name' => ['required', 'string', 'min:2', 'max:120'],
            'guardian_phone' => ['required', 'string', 'min:8', 'max:25'],
            'preferred_time' => ['nullable', 'string', 'max:80'],
            'referral_source' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
        ];
    }
}
