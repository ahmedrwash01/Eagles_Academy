<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Billing\Services\BillingRulesProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

final class PruneProofsCommand extends Command
{
    protected $signature = 'billing:prune-proofs';

    protected $description = 'Delete proof files older than retention months after payment confirmation while keeping metadata rows';

    public function handle(BillingRulesProvider $rulesProvider): int
    {
        $months = $rulesProvider->get()->proofRetentionMonths;
        $cutoff = now()->subMonths($months);

        $proofs = PaymentProof::query()
            ->where('file_path', '!=', '')
            ->whereHas('payment', static fn ($q) => $q
                ->where('status', PaymentStatus::Confirmed->value)
                ->where('paid_at', '<=', $cutoff))
            ->get();

        $deleted = 0;
        foreach ($proofs as $proof) {
            if (Storage::disk('private')->exists($proof->file_path)) {
                Storage::disk('private')->delete($proof->file_path);
            }
            $proof->forceFill(['file_path' => ''])->save();
            $deleted++;
        }

        $this->info("Pruned {$deleted} proof files.");

        return self::SUCCESS;
    }
}
