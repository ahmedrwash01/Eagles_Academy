<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Http\Requests;

use App\Modules\Coaches\Http\Requests\Concerns\SharesCoachRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreCoachRequest extends FormRequest
{
    use SharesCoachRules;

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
            ...$this->baseRules(),
            'create_account' => ['sometimes', 'boolean'],
            'username' => [
                'required_if:create_account,1,true',
                'nullable',
                'string',
                'max:60',
                'regex:/^[a-z0-9._]+$/',
                Rule::unique('users', 'username'),
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ];
    }
}
