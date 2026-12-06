<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Requests;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Players\Enums\TransferType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreTransferRequest extends FormRequest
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
        $branchId = app(CurrentBranch::class)->id();

        return [
            'type' => ['required', 'string', Rule::enum(TransferType::class)],
            'title' => ['required', 'string', 'max:255'],
            'to_team_id' => [
                'nullable',
                'required_if:type,'.TransferType::TeamChange->value,
                'integer',
                Rule::exists('teams', 'id')->where(fn ($q) => $branchId !== null ? $q->where('branch_id', $branchId) : $q),
            ],
            'occurred_on' => ['required', 'date'],
            'details' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
