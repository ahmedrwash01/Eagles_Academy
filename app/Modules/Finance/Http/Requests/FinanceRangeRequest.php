<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Modules\Finance\DTOs\FinanceRange;
use Illuminate\Foundation\Http\FormRequest;

final class FinanceRangeRequest extends FormRequest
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
            'range' => ['nullable', 'string'],
            'month' => ['nullable', 'string'],
            'year' => ['nullable', 'string'],
            'tab' => ['nullable', 'string'],
        ];
    }

    public function toRange(): FinanceRange
    {
        return FinanceRange::fromInput(
            range: $this->string('range')->toString() ?: null,
            month: $this->string('month')->toString() ?: null,
            year: $this->string('year')->toString() ?: null,
        );
    }
}
