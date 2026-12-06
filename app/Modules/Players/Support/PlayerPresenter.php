<?php

declare(strict_types=1);

namespace App\Modules\Players\Support;

use App\Modules\Players\Models\Player;

final class PlayerPresenter
{
    public static function jerseyAndPosition(Player $player): string
    {
        $number = $player->jersey_number !== null ? (string) $player->jersey_number : '-';
        $position = $player->position !== null ? __($player->position->labelKey()) : __('players::messages.no_position');

        return __('players::messages.jersey_position', [
            'number' => $number,
            'position' => $position,
        ]);
    }

    public static function healthCertificateState(Player $player): string
    {
        if ($player->health_certificate_path === null || $player->health_certificate_path === '') {
            return 'missing';
        }

        if ($player->health_certificate_expires_on !== null && $player->health_certificate_expires_on->isPast()) {
            return 'expired';
        }

        if ($player->health_certificate_reviewed_at !== null) {
            return 'reviewed';
        }

        return 'pending_review';
    }

    public static function isKitReceived(Player $player): bool
    {
        if ($player->kitDeliveries->isEmpty()) {
            return false;
        }

        return $player->kitDeliveries->every(fn ($item): bool => $item->delivered_at !== null);
    }
}
