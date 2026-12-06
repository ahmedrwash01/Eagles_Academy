<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Models\Player;
use App\Modules\Players\Support\PhoneNormalizer;
use Illuminate\Support\Str;

final class ManagePlayerLogin
{
    public function enable(Player $player, string $phone): string
    {
        $normalized = PhoneNormalizer::normalize($phone);
        $plain = Str::password(10, symbols: false);

        $player->forceFill([
            'can_login' => true,
            'player_phone' => $normalized,
            'player_password' => $plain,
            'player_must_change_password' => true,
        ])->save();

        return $plain;
    }

    public function disable(Player $player): void
    {
        $player->forceFill([
            'can_login' => false,
        ])->save();

        if (method_exists($player, 'tokens')) {
            $player->tokens()->delete();
        }
    }

    public function resetPassword(Player $player): string
    {
        $plain = Str::password(10, symbols: false);

        $player->forceFill([
            'player_password' => $plain,
            'player_must_change_password' => true,
        ])->save();

        if (method_exists($player, 'tokens')) {
            $player->tokens()->delete();
        }

        return $plain;
    }
}
