<?php

declare(strict_types=1);

namespace App\Modules\Players\Queries;

use App\Modules\Billing\Queries\LateSubscriptions;
use App\Modules\Players\DTOs\PlayerFilters;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Support\PhoneNumber;
use App\Modules\Players\Support\PlayerAge;
use Illuminate\Database\Eloquent\Builder;

final readonly class PlayerIndexQuery
{
    public function __construct(
        private LateSubscriptions $lateSubscriptions,
    ) {}

    /**
     * @return Builder<Player>
     */
    public function build(PlayerFilters $filters): Builder
    {
        $query = Player::query()
            ->select([
                'id', 'branch_id', 'guardian_id', 'team_id', 'name',
                'birth_date', 'position', 'jersey_number', 'kit_size',
                'status', 'joined_at', 'created_at',
            ])
            ->with([
                'guardian:id,name,phone',
                'team:id,coach_id,name_ar,name_en,birth_year',
                'team.coach:id,name',
                'kitDeliveries:id,player_id,item,delivered_at',
            ]);

        $this->applyStatusFilter($query, $filters->status);
        $this->applySearchFilter($query, $filters->search);
        $this->applySecondaryFilters($query, $filters);
        $this->applySort($query, $filters->sort, $filters->direction);

        return $query;
    }

    /** @param Builder<Player> $query */
    private function applyStatusFilter(Builder $query, string $status): void
    {
        match ($status) {
            'active' => $query->where('status', PlayerStatus::Active),
            'pending' => $query->where('status', PlayerStatus::Pending),
            'late' => $query->where('status', '!=', PlayerStatus::Rejected)
                ->whereIn('id', $this->lateSubscriptions->latePlayerIdsQuery()),
            'kit_pending' => $query->where('status', PlayerStatus::Active)
                ->whereHas('kitDeliveries', fn (Builder $q) => $q->whereNull('delivered_at')),
            default => $query->where('status', '!=', PlayerStatus::Rejected),
        };
    }

    /** @param Builder<Player> $query */
    private function applySearchFilter(Builder $query, ?string $search): void
    {
        if ($search === null) {
            return;
        }

        $escaped = addcslashes($search, '\\%_');
        $like = "%{$escaped}%";
        $normalisedDigits = PhoneNumber::normalise($search);
        $digitsLike = strlen($normalisedDigits) >= 4
            ? '%'.addcslashes($normalisedDigits, '\\%_').'%'
            : null;
        $jersey = ctype_digit($search) ? (int) $search : null;

        $query->where(function (Builder $q) use ($like, $digitsLike, $jersey): void {
            $q->where('name', 'like', $like)
                ->orWhereHas('guardian', function (Builder $gq) use ($like, $digitsLike): void {
                    $gq->where('name', 'like', $like);
                    if ($digitsLike !== null) {
                        $gq->orWhere('phone', 'like', $digitsLike);
                    }
                });

            if ($jersey !== null) {
                $q->orWhere('jersey_number', $jersey);
            }
        });
    }

    /** @param Builder<Player> $query */
    private function applySecondaryFilters(Builder $query, PlayerFilters $filters): void
    {
        if ($filters->age !== null) {
            [$from, $to] = PlayerAge::birthDateRangeForAge($filters->age);
            $query->whereDate('birth_date', '>=', $from)
                ->whereDate('birth_date', '<=', $to);
        }

        if ($filters->teamId !== null) {
            $query->where('team_id', $filters->teamId);
        }

        if ($filters->coachId !== null) {
            $query->whereHas('team', fn (Builder $tq) => $tq->where('coach_id', $filters->coachId));
        }

        if ($filters->kit === 'received') {
            $query->whereHas('kitDeliveries')
                ->whereDoesntHave('kitDeliveries', fn (Builder $kq) => $kq->whereNull('delivered_at'));
        } elseif ($filters->kit === 'not_received') {
            $query->whereHas('kitDeliveries', fn (Builder $kq) => $kq->whereNull('delivered_at'));
        }
    }

    /** @param Builder<Player> $query */
    private function applySort(Builder $query, string $sort, string $direction): void
    {
        $dir = $direction === 'asc' ? 'asc' : 'desc';

        match ($sort) {
            'name' => $query->orderBy('name', $dir)->orderByDesc('id'),
            'age' => $query->orderBy('birth_date', $dir === 'asc' ? 'desc' : 'asc')->orderByDesc('id'),
            'joined_at' => $query->orderBy('joined_at', $dir)->orderByDesc('id'),
            default => $query->orderByDesc('joined_at')->orderByDesc('id'),
        };
    }
}
