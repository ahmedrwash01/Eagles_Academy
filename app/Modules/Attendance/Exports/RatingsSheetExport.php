<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Exports;

use App\Modules\Ratings\Models\Rating;
use App\Modules\Shared\Support\Locale;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * @implements WithMapping<Rating>
 */
final class RatingsSheetExport implements FromQuery, WithChunkReading, WithEvents, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private readonly CarbonImmutable $period) {}

    public function title(): string
    {
        return __('attendance::messages.export.ratings_sheet');
    }

    /** @return Builder<Rating> */
    public function query(): Builder
    {
        return Rating::query()
            ->with(['player:id,name,team_id', 'player.team:id,name_ar,name_en', 'coach:id,name'])
            ->whereDate('period', $this->period->startOfMonth()->toDateString())
            ->orderBy('id');
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            __('attendance::messages.export.player'),
            __('attendance::messages.export.team'),
            __('attendance::messages.export.coach'),
            __('attendance::messages.export.average'),
            __('attendance::messages.export.note'),
            __('attendance::messages.export.published'),
        ];
    }

    /**
     * @param  Rating  $row
     * @return list<string>
     */
    public function map(mixed $row): array
    {
        return [
            $row->player->name,
            $row->player->team->name ?? '—',
            $row->coach->name ?? '—',
            (string) $row->average,
            (string) ($row->note ?? ''),
            $row->published_at !== null ? $row->published_at->format('Y-m-d') : __('ratings::messages.statuses.draft'),
        ];
    }

    public function chunkSize(): int
    {
        return 250;
    }

    /** @return array<class-string, callable(AfterSheet): void> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => static function (AfterSheet $event): void {
                $event->sheet->getDelegate()->setRightToLeft(Locale::isRtl());
            },
        ];
    }
}
