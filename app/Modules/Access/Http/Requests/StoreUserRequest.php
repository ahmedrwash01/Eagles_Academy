<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Requests;

use App\Modules\Access\Enums\PageKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+$/', 'max:60', 'unique:users,username'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'pages' => ['nullable', 'array'],
            'pages.*' => ['string', Rule::enum(PageKey::class)],
        ];
    }
}
