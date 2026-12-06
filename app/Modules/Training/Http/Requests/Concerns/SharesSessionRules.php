<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Requests\Concerns;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Training\DTOs\SessionData;
use App\Modules\Training\Enums\SessionType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait SharesSessionRules
{
    /**
     * @return array<string, mixed>
     */
    protected function baseRules(bool $allowRepeat): array
    {
        $branchId = app(CurrentBranch::class)->id();

        $rules = [
            'type' => ['required', Rule::enum(SessionType::class)],
            'team_id' => [
                'nullable',
                'required_if:type,team,goalkeepers',
                'integer',
                Rule::exists('teams', 'id')->where('branch_id', $branchId)->whereNull('deleted_at'),
            ],
            'coach_id' => [
                'required',
                'integer',
                Rule::exists('coaches', 'id')->where('branch_id', $branchId)->whereNull('deleted_at'),
            ],
            'pitch_id' => [
                'required',
                'integer',
                Rule::exists('pitches', 'id')->where('branch_id', $branchId)->whereNull('deleted_at'),
            ],
            'player_id' => [
                'nullable',
                'required_if:type,private',
                'integer',
                Rule::exists('players', 'id')->where('branch_id', $branchId)->where('status', PlayerStatus::Active->value),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:240', 'multiple_of:15'],
        ];

        if ($allowRepeat) {
            $rules['repeat_weeks'] = ['nullable', 'integer', 'min:0', 'max:12'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $startsAt = $this->parsedStartsAt();
            if ($startsAt->lt(now())) {
                $validator->errors()->add('date', __('training::messages.validation.not_in_past'));
            }
        });
    }

    public function toDto(): SessionData
    {
        $type = SessionType::from((string) $this->validated('type'));

        return new SessionData(
            type: $type,
            teamId: $type === SessionType::Private ? null : ($this->filled('team_id') ? (int) $this->validated('team_id') : null),
            coachId: (int) $this->validated('coach_id'),
            pitchId: (int) $this->validated('pitch_id'),
            playerId: $type === SessionType::Private && $this->filled('player_id') ? (int) $this->validated('player_id') : null,
            startsAt: $this->parsedStartsAt(),
            durationMinutes: (int) $this->validated('duration_minutes'),
            repeatWeeks: (int) ($this->validated('repeat_weeks') ?? 0),
        );
    }

    private function parsedStartsAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            "{$this->input('date')} {$this->input('start_time')}",
        ) ?: CarbonImmutable::now();
    }
}
