<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Exports;

use App\Modules\Attendance\Models\AttendanceRecord;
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
 * @implements WithMapping<AttendanceRecord>
 */
final class AttendanceSheetExport implements FromQuery, WithChunkReading, WithEvents, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private readonly CarbonImmutable $period) {}

    public function title(): string
    {
        return __('attendance::messages.export.attendance_sheet');
    }

    /** @return Builder<AttendanceRecord> */
    public function query(): Builder
    {
        $start = $this->period->startOfMonth();
        $end = $this->period->endOfMonth();

        return AttendanceRecord::query()
            ->with(['sheet', 'player:id,name,team_id', 'player.team:id,name_ar,name_en'])
            ->whereHas('sheet', static fn (Builder $q) => $q->whereBetween('recorded_at', [$start, $end]))
            ->orderBy('id');
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            __('attendance::messages.export.player'),
            __('attendance::messages.export.team'),
            __('attendance::messages.export.entry_type'),
            __('attendance::messages.export.recorded_at'),
            __('attendance::messages.export.status'),
        ];
    }

    /**
     * @param  AttendanceRecord  $row
     * @return list<string>
     */
    public function map(mixed $row): array
    {
        return [
            $row->player->name,
            $row->player->team->name ?? '—',
            $row->sheet->attendable_type,
            $row->sheet->recorded_at->format('Y-m-d H:i'),
            __($row->status->labelKey()),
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
