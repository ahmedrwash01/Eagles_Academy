<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Requests;

use App\Modules\Players\DTOs\PlayerFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PlayerIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::in(PlayerFilters::VALID_STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
            'age' => ['nullable', 'integer', 'min:1', 'max:99'],
            'team_id' => ['nullable', 'integer'],
            'coach_id' => ['nullable', 'integer'],
            'kit' => ['nullable', 'string', Rule::in(PlayerFilters::VALID_KITS)],
            'sort' => ['nullable', 'string', Rule::in(PlayerFilters::VALID_SORTS)],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ];
    }

    public function filters(): PlayerFilters
    {
        return PlayerFilters::fromArray($this->validated());
    }
}
