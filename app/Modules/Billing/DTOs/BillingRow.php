<?php

declare(strict_types=1);

namespace App\Modules\Billing\DTOs;

use App\Modules\Billing\Enums\BillingRowState;
use App\Modules\Billing\Enums\BillingRowType;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Enums\PaymentMethod;
use Carbon\CarbonImmutable;

final readonly class BillingRow
{
    public function __construct(
        public BillingRowType $type,
        public int $id,
        public int $playerId,
        public string $playerName,
        public string $itemLabel,
        public string $amount,
        public string $discountAmount,
        public ?PaymentMethod $method,
        public CarbonImmutable $date,
        public BillingRowState $state,
        public int $daysLate = 0,
        public ?string $paymentAccountLabel = null,
        public ?CarbonImmutable $frozenUntil = null,
        public ?FreezeReason $freezeReason = null,
        public ?int $subscriptionId = null,
        public ?int $paymentId = null,
        public bool $isRegistration = false,
        public bool $cooldownActive = false,
    ) {}
}
