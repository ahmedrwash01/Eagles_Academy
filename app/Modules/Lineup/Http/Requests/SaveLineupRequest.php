<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Http\Requests;

use App\Modules\Lineup\Models\LineupFormation;
use App\Modules\Lineup\Queries\EligiblePlayers;
use App\Modules\Training\Models\Fixture;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveLineupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slots'))) {
            $decoded = json_decode((string) $this->input('slots'), true);
            $this->merge(['slots' => is_array($decoded) ? $decoded : []]);
        }

        if (is_string($this->input('bench'))) {
            $decoded = json_decode((string) $this->input('bench'), true);
            $this->merge(['bench' => is_array($decoded) ? $decoded : []]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'formation' => ['required', Rule::in(LineupFormation::validNames())],
            'intent' => ['required', Rule::in(['draft', 'publish'])],
            'lineup_version' => ['required', 'integer', 'min:0'],
            'slots' => ['required', 'array', 'size:11'],
            'slots.*' => ['nullable', 'integer'],
            'bench' => ['nullable', 'array'],
            'bench.*' => ['integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Fixture $fixture */
            $fixture = $this->route('fixture');
            $eligibleIds = app(EligiblePlayers::class)->forFixture($fixture)['eligible']->pluck('id')->all();

            $slots = (array) $this->input('slots', []);
            $bench = array_map('intval', (array) $this->input('bench', []));
            $starterIds = array_values(array_map('intval', array_filter($slots, static fn (mixed $v): bool => $v !== null && $v !== '')));

            if ($this->input('intent') === 'publish' && count($starterIds) !== 11) {
                $validator->errors()->add('slots', __('lineup::messages.validation.publish_requires_eleven'));
            }

            $allIds = array_merge($starterIds, $bench);
            if (count($allIds) !== count(array_unique($allIds))) {
                $validator->errors()->add('slots', __('lineup::messages.validation.duplicate_players'));
            }

            foreach ($allIds as $playerId) {
                if (! in_array($playerId, $eligibleIds, true)) {
                    $validator->errors()->add('slots', __('lineup::messages.validation.ineligible_player'));
                    break;
                }
            }
        });
    }
}
