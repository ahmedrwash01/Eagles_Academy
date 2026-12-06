<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\ProofReviewOverdue;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Billing\Services\BillingRulesProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class ProofReviewAlertsCommand extends Command
{
    protected $signature = 'billing:proof-review-alerts';

    protected $description = 'Dispatch alerts for payment proofs waiting for review longer than SLA hours';

    public function handle(BillingRulesProvider $rulesProvider): int
    {
        $slaHours = $rulesProvider->get()->proofReviewSlaHours;
        $cutoff = now()->subHours($slaHours);

        $proofs = PaymentProof::query()
            ->whereNull('decision')
            ->where('submitted_at', '<=', $cutoff)
            ->whereHas('payment', static fn ($q) => $q->where('status', PaymentStatus::UnderReview->value))
            ->with('payment:id,branch_id')
            ->get();

        $dispatched = 0;
        foreach ($proofs as $proof) {
            if (! Cache::add("proof_review_overdue:{$proof->id}", true, now()->addDays(30))) {
                continue;
            }
            $payment = $proof->payment;
            if ($payment === null) {
                continue;
            }
            $hours = (int) $proof->submitted_at->diffInHours(now());
            ProofReviewOverdue::dispatch($payment->id, $proof->id, $payment->branch_id, $hours);
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} proof review overdue alerts.");

        return self::SUCCESS;
    }
}
