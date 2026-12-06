<?php

declare(strict_types=1);

namespace App\Modules\Trips\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegisterPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'player_id' => ['required', 'integer', Rule::exists('players', 'id')],
        ];
    }
}
