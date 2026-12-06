<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class LoadDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('LoadDataSeeder must never run in production.');
        }

        $branchId = (int) (Branch::query()->value('id') ?? 1);
        $teamId = Team::query()->value('id');
        $guardianId = (int) (Guardian::query()->value('id') ?? Guardian::query()->create([
            'name' => 'Load Guardian',
            'phone' => '01000009999',
        ])->id);

        $now = now()->toDateTimeString();
        $playerRows = [];
        for ($i = 1; $i <= 5000; $i++) {
            $playerRows[] = [
                'branch_id' => $branchId,
                'guardian_id' => $guardianId,
                'team_id' => $teamId,
                'name' => "Load Player {$i}",
                'birth_date' => '2014-05-01',
                'status' => PlayerStatus::Active->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($playerRows) === 500) {
                DB::table('players')->insert($playerRows);
                $playerRows = [];
            }
        }

        $paymentRows = [];
        for ($i = 1; $i <= 10000; $i++) {
            $paymentRows[] = [
                'branch_id' => $branchId,
                'purpose' => PaymentPurpose::Subscription->value,
                'amount' => '850.00',
                'method' => PaymentMethod::Cash->value,
                'status' => PaymentStatus::Confirmed->value,
                'source' => PaymentSource::Manual->value,
                'paid_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($paymentRows) === 1000) {
                DB::table('payments')->insert($paymentRows);
                $paymentRows = [];
            }
        }
    }
}
