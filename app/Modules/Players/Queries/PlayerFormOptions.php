<?php

declare(strict_types=1);

namespace App\Modules\Players\Queries;

use App\Modules\Academy\Models\Team;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\Position;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Support\Collection;

final readonly class PlayerFormOptions
{
    public function __construct(
        private SettingsRepository $settings,
    ) {}

    /**
     * @return array{
     *     teams: Collection<int, Team>,
     *     coaches: Collection<int, Coach>,
     *     positions: list<Position>,
     *     kitSizes: list<int>,
     *     ages: list<int>,
     *     healthCertificateRequired: bool,
     * }
     */
    public function all(): array
    {
        $minAge = $this->settings->int(SettingKey::RegistrationMinAge);
        $maxAge = $this->settings->int(SettingKey::RegistrationMaxAge);

        return [
            'teams' => Team::query()->orderBy('age_min')->get(['id', 'name_ar', 'name_en', 'birth_year']),
            'coaches' => Coach::query()->orderBy('name')->get(['id', 'name']),
            'positions' => Position::cases(),
            'kitSizes' => $this->settings->intList(SettingKey::KitSizes),
            'ages' => $minAge <= $maxAge ? range($minAge, $maxAge) : [],
            'healthCertificateRequired' => $this->settings->bool(SettingKey::HealthCertificateRequired),
        ];
    }
}
