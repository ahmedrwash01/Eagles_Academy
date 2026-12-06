<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Http\Requests;

use App\Modules\Complaints\Enums\ComplaintType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ComplaintType::class)],
            'category_id' => ['required', 'integer', Rule::exists('complaint_categories', 'id')],
            'guardian_id' => ['nullable', 'integer', Rule::exists('guardians', 'id')],
            'player_id' => ['nullable', 'integer', Rule::exists('players', 'id')],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:3000'],
        ];
    }
}
