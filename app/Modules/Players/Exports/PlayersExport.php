<?php

declare(strict_types=1);

namespace App\Modules\Players\Exports;

use App\Modules\Billing\Enums\SubscriptionDisplay;
use App\Modules\Billing\Queries\PlayerBillingStates;
use App\Modules\Players\DTOs\PlayerFilters;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Queries\PlayerIndexQuery;
use App\Modules\Players\Support\PlayerAge;
use App\Modules\Players\Support\PlayerPresenter;
use App\Modules\Shared\Support\Locale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * @implements WithMapping<Player>
 */
final class PlayersExport implements FromQuery, WithChunkReading, WithEvents, WithHeadings, WithMapping
{
    /** @var array<int, array{state: SubscriptionDisplay, planName: ?string, periodEnd: ?Carbon}> */
    private array $billingByPlayer = [];

    public function __construct(
        private readonly PlayerFilters $filters,
        private readonly PlayerIndexQuery $indexQuery,
        private readonly PlayerBillingStates $billingStates,
    ) {}

    /** @return Builder<Player> */
    public function query(): Builder
    {
        return $this->indexQuery->build($this->filters);
    }

    public function chunkSize(): int
    {
        return 250;
    }

    /**
     * @param  iterable<int, Player>  $rows
     * @return iterable<int, Player>
     */
    public function prepareRows(iterable $rows): iterable
    {
        $ids = [];
        foreach ($rows as $row) {
            $ids[] = $row->id;
        }

        $this->billingByPlayer = $this->billingStates->forPlayers($ids);

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            __('players::messages.fields.name'),
            __('players::messages.columns.age'),
            __('players::messages.fields.birth_date'),
            __('players::messages.fields.position'),
            __('players::messages.fields.jersey_number'),
            __('players::messages.fields.team'),
            __('players::messages.columns.coach'),
            __('players::messages.fields.guardian_name'),
            __('players::messages.fields.guardian_phone'),
            __('players::messages.fields.kit_size'),
            __('players::messages.columns.kit'),
            __('players::messages.columns.subscription'),
            __('players::messages.columns.account'),
            __('players::messages.columns.joined_since'),
        ];
    }

    /**
     * @param  Player  $row
     * @return list<string|int|null>
     */
    public function map(mixed $row): array
    {
        $billing = $this->billingByPlayer[$row->id] ?? ['state' => SubscriptionDisplay::None, 'planName' => null];
        $kitReceived = PlayerPresenter::isKitReceived($row);

        return [
            $row->name,
            PlayerAge::years($row->birth_date),
            $row->birth_date->format('Y-m-d'),
            $row->position ? __($row->position->labelKey()) : '',
            $row->jersey_number,
            $row->team->name ?? '',
            $row->team->coach->name ?? '',
            $row->guardian->name,
            $row->guardian->phone,
            $row->kit_size,
            $kitReceived ? __('players::messages.kit.received') : __('players::messages.kit.not_received'),
            __($billing['state']->labelKey()),
            __("players::messages.statuses.{$row->status->value}"),
            $row->joined_at?->format('Y-m-d') ?? '',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $event->sheet->getDelegate()->setRightToLeft(Locale::isRtl());
            },
        ];
    }
}
