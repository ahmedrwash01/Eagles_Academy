<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Requests\Concerns;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Training\DTOs\FixtureData;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait SharesFixtureRules
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $branchId = app(CurrentBranch::class)->id();

        return [
            'team_id' => [
                'required',
                'integer',
                Rule::exists('teams', 'id')->where('branch_id', $branchId)->whereNull('deleted_at'),
            ],
            'opponent_type' => ['required', Rule::in(['external', 'academy'])],
            'opponent' => ['nullable', 'required_if:opponent_type,external', 'string', 'max:120'],
            'opponent_team_id' => [
                'nullable',
                'required_if:opponent_type,academy',
                'integer',
                'different:team_id',
                Rule::exists('teams', 'id')->where('branch_id', $branchId)->whereNull('deleted_at'),
            ],
            'competition_id' => ['nullable', 'integer', 'exists:competitions,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:240', 'multiple_of:15'],
            'pitch_id' => [
                'nullable',
                'integer',
                Rule::exists('pitches', 'id')->where('branch_id', $branchId)->whereNull('deleted_at'),
            ],
            'venue_note' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->parsedKickoffAt()->lt(now())) {
                $validator->errors()->add('date', __('training::messages.validation.not_in_past'));
            }
        });
    }

    public function toDto(): FixtureData
    {
        $isAcademy = $this->validated('opponent_type') === 'academy';

        return new FixtureData(
            teamId: (int) $this->validated('team_id'),
            opponent: $isAcademy ? null : trim((string) $this->validated('opponent')),
            opponentTeamId: $isAcademy && $this->filled('opponent_team_id') ? (int) $this->validated('opponent_team_id') : null,
            competitionId: $this->filled('competition_id') ? (int) $this->validated('competition_id') : null,
            kickoffAt: $this->parsedKickoffAt(),
            durationMinutes: (int) $this->validated('duration_minutes'),
            pitchId: $this->filled('pitch_id') ? (int) $this->validated('pitch_id') : null,
            venueNote: $this->filled('venue_note') ? trim((string) $this->validated('venue_note')) : null,
        );
    }

    private function parsedKickoffAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            "{$this->input('date')} {$this->input('start_time')}",
        ) ?: CarbonImmutable::now();
    }
}
