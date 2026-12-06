<?php

declare(strict_types=1);

namespace App\Modules\Billing\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
final class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'player_id' => null,
            'purpose' => PaymentPurpose::Subscription,
            'amount' => '850.00',
            'method' => PaymentMethod::Card,
            'status' => PaymentStatus::Confirmed,
            'source' => PaymentSource::App,
            'paid_at' => now(),
            'confirmed_by' => null,
        ];
    }
}
