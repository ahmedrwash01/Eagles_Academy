<?php

declare(strict_types=1);

namespace App\Modules\Billing\DTOs;

final readonly class BillingRules
{
    public function __construct(
        public string $dueMode,
        public int $dueDay,
        public int $graceDays,
        public int $autoSuspendDays,
        public int $siblingDiscountPercent,
        public int $freezeMaxDays,
        public int $freezesPerSeason,
        public int $reminderDaysBefore,
        public bool $remindOnDueDay,
        public int $renewalGenerateDaysBefore,
        public int $seasonStartMonth,
        public bool $acceptCashAtAcademy = true,
        public int $proofWindowHours = 72,
        public int $proofMaxAttempts = 3,
        public int $proofReviewSlaHours = 24,
        public bool $activateOnRegistrationApproval = true,
        public int $proofRetentionMonths = 24,
    ) {}
}
