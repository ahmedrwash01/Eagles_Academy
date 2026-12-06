<?php

declare(strict_types=1);

namespace App\Modules\Academy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreCompetitionRequest extends FormRequest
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
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
        ];
    }
}
