<?php

declare(strict_types=1);

namespace App\Modules\Finance\Queries;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Services\TransactionDescriber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final readonly class TransactionsQuery
{
    public function __construct(
        private CurrentBranch $currentBranch,
        private TransactionDescriber $describer,
    ) {}

    /**
     * @return array{rows: LengthAwarePaginator<int, array<string, mixed>>, counts: array{all: int, revenue: int, expenses: int}}
     */
    public function fetch(FinanceRange $range, string $tab = 'all', int $perPage = 15): array
    {
        $branchId = $this->currentBranch->id();
        $counts = [
            'all' => $this->unionQuery($branchId, $range, 'all')->count(),
            'revenue' => $this->unionQuery($branchId, $range, 'revenue')->count(),
            'expenses' => $this->unionQuery($branchId, $range, 'expenses')->count(),
        ];

        $paginated = $this->unionQuery($branchId, $range, $tab)
            ->orderByDesc('tx_date')
            ->orderByDesc('row_id')
            ->paginate($perPage)
            ->withQueryString();

        $paginated->setCollection(collect($this->hydrate($paginated->items())));

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginated */
        return ['rows' => $paginated, 'counts' => $counts];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allForRange(FinanceRange $range, string $tab = 'all'): array
    {
        $items = $this->unionQuery($this->currentBranch->id(), $range, $tab)
            ->orderByDesc('tx_date')
            ->orderByDesc('row_id')
            ->get()
            ->all();

        return $this->hydrate($items);
    }

    private function unionQuery(?int $branchId, FinanceRange $range, string $tab): Builder
    {
        $rev = DB::table('payments as p')
            ->where('p.branch_id', $branchId)
            ->where('p.status', PaymentStatus::Confirmed->value)
            ->whereBetween('p.paid_at', [$range->start, $range->end])
            ->when($tab === 'expenses', static fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->selectRaw("'revenue' as row_type, p.id as row_id, DATE(p.paid_at) as tx_date");

        $exp = DB::table('expenses as e')
            ->where('e.branch_id', $branchId)
            ->whereNull('e.deleted_at')
            ->whereRaw('DATE(e.spent_on) BETWEEN ? AND ?', [$range->start->toDateString(), $range->end->toDateString()])
            ->when($tab === 'revenue', static fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->selectRaw("'expense' as row_type, e.id as row_id, DATE(e.spent_on) as tx_date");

        return DB::query()->fromSub($rev->unionAll($exp), 'finance_transactions');
    }

    /**
     * @param  array<int, object>  $items
     * @return list<array<string, mixed>>
     */
    private function hydrate(array $items): array
    {
        $paymentIds = [];
        $expenseIds = [];
        foreach ($items as $item) {
            if ($item->row_type === 'revenue') {
                $paymentIds[] = (int) $item->row_id;
            } else {
                $expenseIds[] = (int) $item->row_id;
            }
        }

        $payments = $paymentIds !== []
            ? Payment::withoutBranchScope()->with(['player:id,name', 'plan:id,name_ar,name_en', 'confirmer:id,name'])->whereIn('id', $paymentIds)->get()->keyBy('id')
            : collect();
        $descriptions = $this->describer->describeMany($payments);
        $expenses = $expenseIds !== []
            ? Expense::query()->with(['category', 'recorder:id,name'])->whereIn('id', $expenseIds)->get()->keyBy('id')
            : collect();

        $rows = [];
        foreach ($items as $item) {
            if ($item->row_type === 'revenue' && ($p = $payments->get((int) $item->row_id)) instanceof Payment) {
                $method = __($p->method->labelKey()).($p->source === PaymentSource::Pos ? ' - POS' : ($p->source === PaymentSource::App ? ' - '.__('finance::messages.tx.app') : ''));
                $rows[] = [
                    'type' => TransactionType::Revenue,
                    'id' => $p->id,
                    'date' => CarbonImmutable::instance($p->paid_at ?? now())->format('Y-m-d'),
                    'description' => $descriptions[$p->id] ?? '',
                    'badge' => __($p->purpose->labelKey()),
                    'method' => $method,
                    'by' => $p->source === PaymentSource::App ? __('finance::messages.tx.app') : ($p->confirmer->name ?? '—'),
                    'amount' => (float) $p->amount,
                    'signedAmount' => (string) $p->amount,
                    'hasReceipt' => false,
                ];
            } elseif ($item->row_type === 'expense' && ($e = $expenses->get((int) $item->row_id)) instanceof Expense) {
                $rows[] = [
                    'type' => TransactionType::Expense,
                    'id' => $e->id,
                    'date' => $e->spent_on->format('Y-m-d'),
                    'description' => $e->description,
                    'badge' => $e->category->name,
                    'method' => __("finance::messages.paid_from.{$e->paid_from->value}"),
                    'by' => $e->recorder->name ?? '—',
                    'amount' => -(float) $e->amount,
                    'signedAmount' => '-'.$e->amount,
                    'hasReceipt' => $e->receipt_path !== null && $e->receipt_path !== '',
                ];
            }
        }

        return $rows;
    }
}
