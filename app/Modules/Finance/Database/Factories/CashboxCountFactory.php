<?php

declare(strict_types=1);

namespace App\Modules\Finance\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\CashboxCount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashboxCount>
 */
final class CashboxCountFactory extends Factory
{
    protected $model = CashboxCount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'counted_amount' => '1000.00',
            'expected_balance' => '1000.00',
            'difference' => '0.00',
            'note' => null,
            'counted_by' => User::factory(),
            'counted_at' => now(),
        ];
    }
}
