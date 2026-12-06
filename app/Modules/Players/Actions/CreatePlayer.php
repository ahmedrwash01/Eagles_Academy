<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\DTOs\GuardianData;
use App\Modules\Players\DTOs\PlayerData;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;

final readonly class CreatePlayer
{
    public function __construct(
        private StoreHealthCertificate $storeCertificate,
        private ActivatePlayer $activatePlayer,
    ) {}

    public function execute(PlayerData $playerData, GuardianData $guardianData): Player
    {
        return DB::transaction(function () use ($playerData, $guardianData): Player {
            $phone = PhoneNumber::normalise($guardianData->phone);

            $guardian = Guardian::query()->firstOrCreate(
                ['phone' => $phone],
                [
                    'name' => $guardianData->name,
                    'address' => $guardianData->address,
                ],
            );

            $player = Player::query()->create([
                'guardian_id' => $guardian->id,
                'team_id' => $playerData->teamId,
                'name' => $playerData->name,
                'birth_date' => $playerData->birthDate,
                'position' => $playerData->position,
                'jersey_number' => $playerData->jerseyNumber,
                'kit_size' => $playerData->kitSize,
                'status' => PlayerStatus::Pending,
                'registered_via' => RegistrationSource::Manual,
            ]);

            if ($playerData->healthCertificate !== null || $playerData->healthCertificateExpiresOn !== null) {
                $this->storeCertificate->execute(
                    $player,
                    $playerData->healthCertificate,
                    $playerData->healthCertificateExpiresOn,
                );
            }

            if ($playerData->activateNow) {
                $this->activatePlayer->execute($player);
            }

            return $player;
        });
    }
}
