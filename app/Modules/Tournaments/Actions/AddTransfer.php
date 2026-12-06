<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Actions;

use App\Modules\Academy\Models\Competition;
use App\Modules\Tournaments\Models\CompetitionTransfer;
use Illuminate\Support\Carbon;

final class AddTransfer
{
    public function handle(
        Competition $competition,
        string $playerName,
        string $fromClub,
        string $toClub,
        Carbon $transferredOn,
        ?string $note,
        int $userId,
    ): CompetitionTransfer {
        /** @var CompetitionTransfer $transfer */
        $transfer = $competition->transfers()->create([
            'player_name' => $playerName,
            'from_club' => $fromClub,
            'to_club' => $toClub,
            'transferred_on' => $transferredOn,
            'note' => $note,
            'created_by' => $userId,
        ]);

        return $transfer;
    }
}
