<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $mustChange = (bool) ($this->user()->must_change_password ?? false);

        return [
            'current_password' => [
                Rule::requiredIf(! $mustChange),
                'nullable',
                'string',
                ...($mustChange ? [] : ['current_password']),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
