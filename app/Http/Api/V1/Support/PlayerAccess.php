<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Support;

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Http\Request;

final class PlayerAccess
{
    public static function resolveOwnedPlayer(Request $request, string|int $playerId): Player
    {
        $actor = ApiActor::resolve($request);
        abort_if($actor === null, 401, __('Unauthenticated.'));

        $player = Player::withoutBranchScope()
            ->with(['team.coach', 'guardian', 'branch'])
            ->findOrFail((int) $playerId);

        if ($actor instanceof Guardian && $player->guardian_id === $actor->id) {
            return $player;
        }

        if ($actor instanceof Player && $player->id === $actor->id) {
            return $player;
        }

        abort(403, app()->getLocale() === 'en'
            ? 'You are not allowed to access this player.'
            : 'غير مصرح لك بالوصول إلى بيانات هذا اللاعب.');
    }

    public static function assertActive(Player $player): void
    {
        if (! in_array($player->status, [PlayerStatus::Active, PlayerStatus::Frozen], true)) {
            abort(403, app()->getLocale() === 'en'
                ? 'This account is not active yet. Please complete your subscription payment.'
                : 'هذا الحساب غير نشط حالياً. يرجى سداد الاشتراك أولاً.');
        }
    }

    public static function mapStatus(PlayerStatus $status): string
    {
        return match ($status) {
            PlayerStatus::Active, PlayerStatus::Frozen => 'active',
            PlayerStatus::Suspended, PlayerStatus::Rejected => 'suspended',
            PlayerStatus::Pending => 'inactive',
        };
    }
}
