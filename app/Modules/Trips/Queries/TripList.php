<?php

declare(strict_types=1);

namespace App\Modules\Trips\Queries;

use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class TripList
{
    public function paginate(?string $filter, ?string $search): LengthAwarePaginator
    {
        $query = Trip::query()
            ->withCount('activeRegistrations')
            ->when(
                $search !== null && trim($search) !== '',
                static function (Builder $q) use ($search): void {
                    $term = '%'.trim($search).'%';
                    $q->where(static function (Builder $sub) use ($term): void {
                        $sub->where('title_ar', 'like', $term)
                            ->orWhere('title_en', 'like', $term)
                            ->orWhere('destination', 'like', $term);
                    });
                },
            );

        $this->applyFilter($query, $filter);

        return $query
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $today = today()->toDateString();
        $now = now();

        return [
            'all' => Trip::query()->count(),
            'open' => Trip::query()
                ->where('status', TripStatus::Published->value)
                ->whereDate('starts_on', '>=', $today)
                ->where(static fn (Builder $q) => $q->whereNull('registration_opens_at')->orWhere('registration_opens_at', '<=', $now))
                ->where(static fn (Builder $q) => $q->whereNull('payment_due_on')->orWhereDate('payment_due_on', '>=', $today))
                ->count(),
            'upcoming' => Trip::query()
                ->where('status', TripStatus::Published->value)
                ->where('registration_opens_at', '>', $now)
                ->count(),
            'closed' => Trip::query()
                ->where('status', TripStatus::Published->value)
                ->where(static function (Builder $q) use ($today): void {
                    $q->whereDate('starts_on', '<', $today)
                        ->orWhereDate('payment_due_on', '<', $today);
                })
                ->count(),
            'cancelled' => Trip::query()->where('status', TripStatus::Cancelled->value)->count(),
        ];
    }

    private function applyFilter(Builder $query, ?string $filter): void
    {
        $today = today()->toDateString();
        $now = now();

        match ($filter) {
            'open' => $query->where('status', TripStatus::Published->value)
                ->whereDate('starts_on', '>=', $today)
                ->where(static fn (Builder $q) => $q->whereNull('registration_opens_at')->orWhere('registration_opens_at', '<=', $now))
                ->where(static fn (Builder $q) => $q->whereNull('payment_due_on')->orWhereDate('payment_due_on', '>=', $today)),
            'upcoming' => $query->where('status', TripStatus::Published->value)
                ->where('registration_opens_at', '>', $now),
            'closed' => $query->where('status', TripStatus::Published->value)
                ->where(static function (Builder $q) use ($today): void {
                    $q->whereDate('starts_on', '<', $today)
                        ->orWhereDate('payment_due_on', '<', $today);
                }),
            'cancelled' => $query->where('status', TripStatus::Cancelled->value),
            default => null,
        };
    }
}
