<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Billing\DTOs\BillingRow;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Enums\PlayerStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final readonly class BillingRowsQuery
{
    public function __construct(
        private CurrentBranch $currentBranch,
        private SubscriptionRules $rules,
        private BillingRowMapper $mapper,
    ) {}

    /**
     * @return array{rows: LengthAwarePaginator<int, BillingRow>, counts: array{all: int, needs_action: int, late: int, frozen: int}}
     */
    public function fetch(string $tab = 'all', int $perPage = 10): array
    {
        $branchId = $this->currentBranch->id();
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();
        $cutoff = $this->rules->lateCutoffDate()->toDateString();

        $counts = [
            'all' => $this->unionQuery($branchId, $monthStart, $monthEnd, $cutoff, 'all')->count(),
            'needs_action' => $this->unionQuery($branchId, $monthStart, $monthEnd, $cutoff, 'needs_action')->count(),
            'late' => $this->unionQuery($branchId, $monthStart, $monthEnd, $cutoff, 'late')->count(),
            'frozen' => $this->unionQuery($branchId, $monthStart, $monthEnd, $cutoff, 'frozen')->count(),
        ];

        $paginated = $this->unionQuery($branchId, $monthStart, $monthEnd, $cutoff, $tab)
            ->orderByDesc('sort_date')
            ->orderByDesc('row_id')
            ->paginate($perPage)
            ->withQueryString();

        $paginated->setCollection(collect($this->hydrate($paginated->items())));

        /** @var LengthAwarePaginator<int, BillingRow> $paginated */
        return ['rows' => $paginated, 'counts' => $counts];
    }

    private function unionQuery(?int $branchId, string $monthStart, string $monthEnd, string $cutoff, string $tab): Builder
    {
        $payments = DB::table('payments as p')
            ->join('players as pl', 'pl.id', '=', 'p.player_id')
            ->when($branchId !== null, static fn (Builder $q) => $q->where('p.branch_id', $branchId))
            ->where('p.status', '!=', PaymentStatus::Refunded->value)
            ->where(function (Builder $q) use ($monthStart, $monthEnd): void {
                $q->whereIn('p.status', [PaymentStatus::Pending->value, PaymentStatus::AwaitingProof->value, PaymentStatus::UnderReview->value, PaymentStatus::Rejected->value])
                    ->orWhere(function (Builder $q2): void {
                        $q2->where('p.status', PaymentStatus::Confirmed->value)
                            ->where('p.purpose', PaymentPurpose::Registration->value)
                            ->where('pl.status', PlayerStatus::Pending->value);
                    })
                    ->orWhereBetween('p.created_at', [$monthStart, $monthEnd]);
            })
            ->when($tab === 'needs_action', function (Builder $q): void {
                $q->where(function (Builder $q2): void {
                    $q2->whereIn('p.status', [PaymentStatus::Pending->value, PaymentStatus::UnderReview->value])
                        ->orWhere(function (Builder $q3): void {
                            $q3->where('p.status', PaymentStatus::Confirmed->value)
                                ->where('p.purpose', PaymentPurpose::Registration->value)
                                ->where('pl.status', PlayerStatus::Pending->value);
                        });
                });
            })
            ->when(in_array($tab, ['late', 'frozen'], true), static fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->selectRaw("'payment' as row_type, p.id as row_id, COALESCE(p.paid_at, p.created_at) as sort_date");

        $subs = DB::table('subscriptions as s')
            ->join('players as pl', 'pl.id', '=', 's.player_id')
            ->leftJoin('payments as lp', 'lp.id', '=', 's.payment_id')
            ->when($branchId !== null, static fn (Builder $q) => $q->where('pl.branch_id', $branchId))
            ->where('s.status', SubscriptionStatus::Unpaid->value)
            ->where(static fn (Builder $q) => $q->whereNull('s.payment_id')->orWhereNotIn('lp.status', [PaymentStatus::Pending->value, PaymentStatus::AwaitingProof->value, PaymentStatus::UnderReview->value]))
            ->when($tab === 'late', static fn (Builder $q) => $q->whereDate('s.due_on', '<', $cutoff))
            ->when(in_array($tab, ['needs_action', 'frozen'], true), static fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->selectRaw("'subscription' as row_type, s.id as row_id, s.due_on as sort_date");

        $freezes = DB::table('subscription_freezes as f')
            ->join('players as pl', 'pl.id', '=', 'f.player_id')
            ->when($branchId !== null, static fn (Builder $q) => $q->where('pl.branch_id', $branchId))
            ->whereNull('f.ended_at')
            ->when(in_array($tab, ['needs_action', 'late'], true), static fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->selectRaw("'freeze' as row_type, f.id as row_id, f.starts_on as sort_date");

        return DB::query()->fromSub($payments->unionAll($subs)->unionAll($freezes), 'billing_rows');
    }

    /**
     * @param  array<int, object>  $items
     * @return list<BillingRow>
     */
    private function hydrate(array $items): array
    {
        $paymentIds = [];
        $subIds = [];
        $freezeIds = [];

        foreach ($items as $item) {
            match ($item->row_type) {
                'payment' => $paymentIds[] = (int) $item->row_id,
                'subscription' => $subIds[] = (int) $item->row_id,
                'freeze' => $freezeIds[] = (int) $item->row_id,
                default => null,
            };
        }

        $payments = $paymentIds !== [] ? Payment::withoutBranchScope()->with(['player:id,name,status,suspension_source', 'plan', 'paymentAccount:id,provider_label'])->whereIn('id', $paymentIds)->get()->keyBy('id') : collect();
        $subs = $subIds !== [] ? Subscription::query()->with(['player:id,name,status,suspension_source', 'plan'])->whereIn('id', $subIds)->get()->keyBy('id') : collect();
        $freezes = $freezeIds !== [] ? SubscriptionFreeze::query()->with(['player:id,name,status', 'subscription.plan'])->whereIn('id', $freezeIds)->get()->keyBy('id') : collect();

        $rows = [];
        foreach ($items as $item) {
            if ($item->row_type === 'payment' && ($p = $payments->get((int) $item->row_id)) instanceof Payment && $p->player !== null) {
                $rows[] = $this->mapper->fromPayment($p);
            } elseif ($item->row_type === 'subscription' && ($s = $subs->get((int) $item->row_id)) instanceof Subscription && $s->player !== null) {
                $rows[] = $this->mapper->fromSubscription($s);
            } elseif ($item->row_type === 'freeze' && ($f = $freezes->get((int) $item->row_id)) instanceof SubscriptionFreeze) {
                $rows[] = $this->mapper->fromFreeze($f);
            }
        }

        return $rows;
    }
}
