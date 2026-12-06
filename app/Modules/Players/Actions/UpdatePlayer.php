<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\DTOs\GuardianData;
use App\Modules\Players\DTOs\PlayerData;
use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Models\PlayerTransfer;
use App\Modules\Players\Support\PhoneNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final readonly class UpdatePlayer
{
    public function __construct(
        private StoreHealthCertificate $storeCertificate,
    ) {}

    public function execute(Player $player, PlayerData $playerData, GuardianData $guardianData): Player
    {
        return DB::transaction(function () use ($player, $playerData, $guardianData): Player {
            $guardian = $this->resolveGuardian($player, $guardianData);
            $previousTeamId = $player->team_id;

            $player->forceFill([
                'guardian_id' => $guardian->id,
                'team_id' => $playerData->teamId,
                'name' => $playerData->name,
                'birth_date' => $playerData->birthDate,
                'position' => $playerData->position,
                'jersey_number' => $playerData->jerseyNumber,
                'kit_size' => $playerData->kitSize,
            ])->save();

            if ($previousTeamId !== $playerData->teamId) {
                PlayerTransfer::query()->create([
                    'player_id' => $player->id,
                    'type' => TransferType::TeamChange,
                    'title' => __('players::messages.transfers.team_change_title'),
                    'details' => null,
                    'occurred_on' => now()->toDateString(),
                    'from_team_id' => $previousTeamId,
                    'to_team_id' => $playerData->teamId,
                    'created_by' => Auth::id(),
                ]);
            }

            if ($playerData->healthCertificate !== null || $playerData->healthCertificateExpiresOn !== null) {
                $this->storeCertificate->execute(
                    $player,
                    $playerData->healthCertificate,
                    $playerData->healthCertificateExpiresOn,
                );
            }

            return $player;
        });
    }

    private function resolveGuardian(Player $player, GuardianData $data): Guardian
    {
        $phone = PhoneNumber::normalise($data->phone);
        $existing = Guardian::query()->where('phone', $phone)->first();

        if ($existing instanceof Guardian) {
            if ($existing->id === $player->guardian_id) {
                $existing->forceFill([
                    'name' => $data->name,
                    'address' => $data->address,
                ])->save();
            }

            return $existing;
        }

        return Guardian::query()->create([
            'phone' => $phone,
            'name' => $data->name,
            'address' => $data->address,
        ]);
    }
}
