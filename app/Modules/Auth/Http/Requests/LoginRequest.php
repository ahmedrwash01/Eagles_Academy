<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

final class LoginRequest extends FormRequest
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
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => __('auth::messages.validation.username_required'),
            'password.required' => __('auth::messages.validation.password_required'),
        ];
    }

    public function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower((string) $this->string('username')).'|'.($this->ip() ?? 'unknown')
        );
    }
}
