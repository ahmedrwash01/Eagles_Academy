<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Http\Requests;

use App\Modules\Ratings\Models\RatingCriterion;
use Illuminate\Foundation\Http\FormRequest;

final class SaveRatingRequest extends FormRequest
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
            'period' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'scores' => ['required', 'array'],
        ];

        foreach (RatingCriterion::query()->active()->get(['id', 'min_score', 'max_score']) as $criterion) {
            $rules["scores.{$criterion->id}"] = [
                'required',
                'integer',
                "min:{$criterion->min_score}",
                "max:{$criterion->max_score}",
            ];
        }

        return $rules;
    }
}
