<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Models\CashboxCount;
use App\Modules\Finance\Models\CashboxEntry;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final readonly class CashboxLedger
{
    public function __construct(private CurrentBranch $currentBranch) {}

    public function record(
        CashboxEntryKind $kind,
        string $amount,
        ?Model $reference = null,
        ?string $note = null,
        ?int $createdByUserId = null,
        ?CarbonInterface $occurredAt = null,
        ?int $branchId = null,
    ): CashboxEntry {
        return CashboxEntry::withoutBranchScope()->create([
            'branch_id' => $branchId ?? $this->currentBranch->id(),
            'amount' => $amount,
            'kind' => $kind,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'created_by' => $createdByUserId,
            'occurred_at' => $occurredAt ?? now(),
        ]);
    }

    public function balance(?int $branchId = null): string
    {
        $query = $branchId !== null
            ? CashboxEntry::withoutBranchScope()->where('branch_id', $branchId)
            : CashboxEntry::query();

        return number_format((float) $query->sum('amount'), 2, '.', '');
    }

    public function lastCount(?int $branchId = null): ?CashboxCount
    {
        $query = $branchId !== null
            ? CashboxCount::withoutBranchScope()->where('branch_id', $branchId)
            : CashboxCount::query();

        return $query->with('counter:id,name')->latest('counted_at')->latest('id')->first();
    }

    /**
     * @template T
     *
     * @param  callable(string): T  $callback
     * @return T
     */
    public function withinBranchLock(int $branchId, callable $callback): mixed
    {
        return DB::transaction(function () use ($branchId, $callback) {
            Branch::query()->whereKey($branchId)->lockForUpdate()->first();

            return $callback($this->balance($branchId));
        });
    }
}
