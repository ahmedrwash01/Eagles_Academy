<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Sections;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Enums\ProfileSlot;
use App\Modules\Players\Support\PlayerPresenter;

final class HealthCertificateSection implements ProfileSection
{
    public function key(): string
    {
        return 'health-certificate';
    }

    public function page(): PageKey
    {
        return PageKey::Players;
    }

    public function slot(): ProfileSlot
    {
        return ProfileSlot::Top;
    }

    public function order(): int
    {
        return 20;
    }

    public function view(): string
    {
        return 'players::sections.health-certificate';
    }

    public function data(Player $player): array
    {
        return [
            'player' => $player,
            'state' => PlayerPresenter::healthCertificateState($player),
            'uploadedLabel' => $player->health_certificate_uploaded_at?->format('Y-m-d'),
            'expiresLabel' => $player->health_certificate_expires_on?->format('Y-m-d'),
        ];
    }
}
