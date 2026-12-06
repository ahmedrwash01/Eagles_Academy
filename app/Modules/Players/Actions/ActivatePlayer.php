<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Exceptions\PlayerCannotBeActivated;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;

final readonly class ActivatePlayer
{
    public function __construct(
        private SettingsRepository $settings,
    ) {}

    public function execute(Player $player): Player
    {
        if ($player->status !== PlayerStatus::Pending) {
            throw new PlayerCannotBeActivated(__('players::messages.errors.not_pending'));
        }

        if (
            $this->settings->bool(SettingKey::HealthCertificateRequired)
            && ($player->health_certificate_path === null || $player->health_certificate_path === '')
        ) {
            throw new PlayerCannotBeActivated(__('players::messages.errors.missing_certificate'));
        }

        $now = now();
        $player->forceFill([
            'status' => PlayerStatus::Active,
            'activated_at' => $now,
            'joined_at' => $player->joined_at ?? $now,
        ])->save();

        event(new PlayerActivated($player));

        return $player;
    }
}
