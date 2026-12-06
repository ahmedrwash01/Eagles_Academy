<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Requests\Concerns;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Players\DTOs\GuardianData;
use App\Modules\Players\DTOs\PlayerData;
use App\Modules\Players\Enums\Position;
use App\Modules\Players\Rules\EgyptianMobile;
use App\Modules\Players\Support\PlayerAge;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

trait SharesPlayerRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function sharedPlayerRules(?int $ignorePlayerId = null, bool $requireCertificateOnActivate = false): array
    {
        $settings = app(SettingsRepository::class);
        $minAge = $settings->int(SettingKey::RegistrationMinAge);
        $maxAge = $settings->int(SettingKey::RegistrationMaxAge);
        $kitSizes = $settings->intList(SettingKey::KitSizes);
        $branchId = app(CurrentBranch::class)->id();
        $teamId = $this->input('team_id');

        $jerseyUnique = Rule::unique('players', 'jersey_number')
            ->where(fn ($q) => $q->where('team_id', $teamId));
        if ($ignorePlayerId !== null) {
            $jerseyUnique->ignore($ignorePlayerId);
        }

        $certRules = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        if ($requireCertificateOnActivate && $this->boolean('activate_now') && $settings->bool(SettingKey::HealthCertificateRequired)) {
            array_unshift($certRules, 'required');
        } else {
            array_unshift($certRules, 'nullable');
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => [
                'required',
                'date',
                'before:today',
                function (string $attribute, mixed $value, \Closure $fail) use ($minAge, $maxAge): void {
                    if (! is_string($value)) {
                        return;
                    }
                    $age = PlayerAge::years(CarbonImmutable::parse($value));
                    if ($age < $minAge || $age > $maxAge) {
                        $fail(__('players::messages.validation.age_range', ['min' => $minAge, 'max' => $maxAge]));
                    }
                },
            ],
            'position' => ['nullable', 'string', Rule::enum(Position::class)],
            'jersey_number' => array_filter([
                'nullable',
                'integer',
                'min:1',
                'max:99',
                is_numeric($teamId) ? $jerseyUnique : null,
            ]),
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('teams', 'id')->where(fn ($q) => $branchId !== null ? $q->where('branch_id', $branchId) : $q),
            ],
            'kit_size' => ['nullable', 'integer', Rule::in($kitSizes)],
            'guardian_phone' => ['required', 'string', new EgyptianMobile],
            'guardian_name' => ['required', 'string', 'max:255'],
            'guardian_address' => ['nullable', 'string', 'max:255'],
            'health_certificate' => $certRules,
            'health_certificate_expires_on' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'health_certificate.required' => __('players::messages.validation.certificate_required_to_activate'),
            'jersey_number.unique' => __('players::messages.validation.jersey_taken'),
        ];
    }

    public function toPlayerData(bool $activateNow = false): PlayerData
    {
        $positionValue = $this->validated('position');

        return new PlayerData(
            name: (string) $this->validated('name'),
            birthDate: (string) $this->validated('birth_date'),
            position: is_string($positionValue) && $positionValue !== '' ? Position::from($positionValue) : null,
            jerseyNumber: is_numeric($this->validated('jersey_number')) ? (int) $this->validated('jersey_number') : null,
            teamId: is_numeric($this->validated('team_id')) ? (int) $this->validated('team_id') : null,
            kitSize: is_numeric($this->validated('kit_size')) ? (int) $this->validated('kit_size') : null,
            healthCertificate: $this->file('health_certificate'),
            healthCertificateExpiresOn: $this->validated('health_certificate_expires_on'),
            activateNow: $activateNow,
        );
    }

    public function toGuardianData(): GuardianData
    {
        return new GuardianData(
            phone: (string) $this->validated('guardian_phone'),
            name: (string) $this->validated('guardian_name'),
            address: $this->validated('guardian_address'),
        );
    }
}
