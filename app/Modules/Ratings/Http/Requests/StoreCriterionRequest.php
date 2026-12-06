<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreCriterionRequest extends FormRequest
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
        $rules = [
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
        ];

        if ($this->isMethod('POST')) {
            $rules['min_score'] = ['sometimes', 'integer', 'min:1', 'max:10'];
            $rules['max_score'] = ['sometimes', 'integer', 'min:1', 'max:20', 'gte:min_score'];
        }

        return $rules;
    }
}
