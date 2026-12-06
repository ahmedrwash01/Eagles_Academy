<?php

declare(strict_types=1);

namespace App\Modules\Billing\Database\Factories;

use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionFreeze>
 */
final class SubscriptionFreezeFactory extends Factory
{
    protected $model = SubscriptionFreeze::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $starts = now()->toDateString();

        return [
            'subscription_id' => Subscription::factory(),
            'player_id' => Player::factory(),
            'reason' => FreezeReason::Injury,
            'starts_on' => $starts,
            'ends_on' => now()->addDays(14)->toDateString(),
            'ended_at' => null,
            'created_by' => null,
        ];
    }
}
