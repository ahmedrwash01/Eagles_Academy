<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Support;

use App\Modules\Access\Models\User;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Support\PlayerAge;

final class MobileUserPayload
{
    /** @return array<string, mixed> */
    public static function playerSummary(Player $player): array
    {
        $player->loadMissing('team');

        return [
            'id' => (string) $player->id,
            'name' => $player->name,
            'number' => $player->jersey_number,
            'age' => PlayerAge::years($player->birth_date),
            'team' => $player->team?->name,
            'position' => $player->position?->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function forGuardian(Guardian $guardian): array
    {
        $players = $guardian->players()
            ->with('team')
            ->orderBy('id')
            ->get();

        $status = 'inactive';

        if ($players->contains(static fn (Player $p): bool => in_array($p->status, [PlayerStatus::Active, PlayerStatus::Frozen], true))) {
            $status = 'active';
        } elseif ($players->isNotEmpty() && $players->every(static fn (Player $p): bool => in_array($p->status, [PlayerStatus::Suspended, PlayerStatus::Rejected], true))) {
            $status = 'suspended';
        }

        return [
            'id' => (string) $guardian->id,
            'name' => $guardian->name,
            'phone' => $guardian->phone,
            'role' => 'parent',
            'status' => $status,
            'players' => $players->map(static fn (Player $p): array => self::playerSummary($p))->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function forPlayer(Player $player): array
    {
        $status = match ($player->status) {
            PlayerStatus::Active, PlayerStatus::Frozen => 'active',
            PlayerStatus::Suspended, PlayerStatus::Rejected => 'suspended',
            PlayerStatus::Pending => 'inactive',
        };

        return [
            'id' => (string) $player->id,
            'name' => $player->name,
            'phone' => $player->player_phone,
            'role' => 'player',
            'status' => $status,
            'players' => [self::playerSummary($player)],
        ];
    }

    /** @return array<string, mixed> */
    public static function forCoach(User $user): array
    {
        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'role' => 'coach',
            'status' => $user->is_active ? 'active' : 'suspended',
            'players' => [],
        ];
    }

    /** @return array<string, mixed> */
    public static function forAuthenticated(mixed $actor): array
    {
        if ($actor instanceof Guardian) {
            return self::forGuardian($actor);
        }

        if ($actor instanceof Player) {
            return self::forPlayer($actor);
        }

        if ($actor instanceof User) {
            return self::forCoach($actor);
        }

        abort(401, __('Unauthenticated.'));
    }
}
