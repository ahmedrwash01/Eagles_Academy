<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Requests;

use App\Modules\Players\Models\Player;
use App\Modules\Players\Rules\EgyptianMobile;
use App\Modules\Players\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePlayerAppLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('player_phone')) {
            $this->merge([
                'player_phone' => PhoneNormalizer::normalize((string) $this->input('player_phone')),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Player|null $player */
        $player = $this->route('player');

        return [
            'action' => ['required', 'in:enable,disable'],
            'player_phone' => [
                'required_if:action,enable',
                'nullable',
                'string',
                new EgyptianMobile(),
                Rule::unique('players', 'player_phone')->ignore($player?->id),
            ],
        ];
    }
}
