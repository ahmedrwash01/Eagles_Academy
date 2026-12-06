<?php

declare(strict_types=1);

namespace App\Modules\Academy\Queries;

use App\Modules\Academy\Models\Competition;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\Models\Pitch;
use Illuminate\Support\Collection;

final class TeamFormOptions
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array{
     *     coaches: Collection<int, Coach>,
     *     pitches: Collection<int, Pitch>,
     *     competitions: Collection<int, Competition>,
     *     minAge: int,
     *     maxAge: int
     * }
     */
    public function fetch(): array
    {
        return [
            'coaches' => Coach::query()->orderBy('name')->get(['id', 'name']),
            'pitches' => Pitch::query()->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'competitions' => Competition::query()->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'minAge' => $this->settings->int(SettingKey::RegistrationMinAge),
            'maxAge' => $this->settings->int(SettingKey::RegistrationMaxAge),
        ];
    }
}
