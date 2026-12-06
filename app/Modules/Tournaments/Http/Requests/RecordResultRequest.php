<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RecordResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'our_score' => ['nullable', 'integer', 'min:0', 'max:99', 'required_with:opponent_score'],
            'opponent_score' => ['nullable', 'integer', 'min:0', 'max:99', 'required_with:our_score'],
        ];
    }
}
