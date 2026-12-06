<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\Position;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Collection;

final class DemoPendingPlayersSeeder
{
    /**
     * @param  Collection<int, Team>  $teams
     */
    public function seed(Branch $branch, Collection $teams, DemoPlayersSeeder $helpers, string $certPath): void
    {
        $now = now();
        $methods = [
            PaymentMethod::Card,
            PaymentMethod::Instapay,
            PaymentMethod::Cash,
            null,
            PaymentMethod::Wallet,
            PaymentMethod::Cash,
            null,
        ];

        for ($i = 0; $i < 7; $i++) {
            $guardian = Guardian::query()->create([
                'name' => $helpers->arabicName(450 + $i),
                'phone' => $helpers->phoneFor(400 + $i),
                'address' => $helpers->addressFor($i),
            ]);
            $team = $teams[$i % $teams->count()];
            $player = Player::withoutBranchScope()->create([
                'branch_id' => $branch->id,
                'guardian_id' => $guardian->id,
                'team_id' => $team->id,
                'name' => $helpers->arabicName(400 + $i),
                'birth_date' => $now->copy()->subYears(9 + ($i % 6))->toDateString(),
                'position' => Position::cases()[$i % 5],
                'kit_size' => [8, 10, 12][$i % 3],
                'status' => PlayerStatus::Pending,
                'registered_via' => RegistrationSource::App,
                'health_certificate_path' => $i < 5 ? $certPath : null,
                'health_certificate_uploaded_at' => $i < 5 ? $now->copy()->subHours($i + 1) : null,
                'created_at' => $now->copy()->subHours(($i + 1) * 3),
            ]);

            $method = $methods[$i];
            if ($method instanceof PaymentMethod) {
                $isCash = $method === PaymentMethod::Cash;
                Payment::withoutBranchScope()->create([
                    'branch_id' => $branch->id,
                    'player_id' => $player->id,
                    'purpose' => PaymentPurpose::Registration,
                    'amount' => '850.00',
                    'method' => $method,
                    'status' => $isCash ? PaymentStatus::Pending : PaymentStatus::Confirmed,
                    'source' => PaymentSource::App,
                    'paid_at' => $isCash ? null : $now->copy()->subHours($i + 1),
                ]);
            }
        }
    }
}
