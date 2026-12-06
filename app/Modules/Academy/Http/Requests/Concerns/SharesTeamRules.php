<?php

declare(strict_types=1);

namespace App\Modules\Academy\Http\Requests\Concerns;

use App\Modules\Academy\DTOs\TeamData;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait SharesTeamRules
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $branchId = app(CurrentBranch::class)->id();
        $settings = app(SettingsRepository::class);
        $minAge = $settings->int(SettingKey::RegistrationMinAge);
        $maxAge = $settings->int(SettingKey::RegistrationMaxAge);
        $currentYear = (int) now()->format('Y');

        return [
            'name_ar' => ['nullable', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'coach_id' => [
                'nullable',
                'integer',
                Rule::exists('coaches', 'id')
                    ->where('branch_id', $branchId)
                    ->whereNull('deleted_at'),
            ],
            'default_pitch_id' => [
                'nullable',
                'integer',
                Rule::exists('pitches', 'id')->where('branch_id', $branchId),
            ],
            'birth_year' => ['nullable', 'integer', 'digits:4', 'min:1990', "max:{$currentYear}"],
            'age_min' => ['required', 'integer', "min:{$minAge}", "max:{$maxAge}"],
            'age_max' => ['required', 'integer', "min:{$minAge}", "max:{$maxAge}", 'gte:age_min'],
            'competitions' => ['nullable', 'array'],
            'competitions.*' => ['integer', 'exists:competitions,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $nameAr = trim((string) $this->input('name_ar', ''));
            $nameEn = trim((string) $this->input('name_en', ''));
            $birthYear = $this->input('birth_year');

            if ($nameAr === '' && $nameEn === '' && ($birthYear === null || $birthYear === '')) {
                $validator->errors()->add('name_ar', __('academy::messages.validation.name_or_birth_year_required'));
            }
        });
    }

    public function toDto(): TeamData
    {
        $competitions = array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            (array) $this->validated('competitions', []),
        )));

        return new TeamData(
            nameAr: $this->validated('name_ar'),
            nameEn: $this->validated('name_en'),
            coachId: $this->filled('coach_id') ? (int) $this->validated('coach_id') : null,
            defaultPitchId: $this->filled('default_pitch_id') ? (int) $this->validated('default_pitch_id') : null,
            birthYear: $this->filled('birth_year') ? (int) $this->validated('birth_year') : null,
            ageMin: (int) $this->validated('age_min'),
            ageMax: (int) $this->validated('age_max'),
            competitionIds: $competitions,
        );
    }
}
