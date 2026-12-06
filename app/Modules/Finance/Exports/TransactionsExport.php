<?php

declare(strict_types=1);

namespace App\Modules\Finance\Exports;

use App\Modules\Shared\Support\Locale;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\BeforeSheet;

final readonly class TransactionsExport implements FromCollection, WithEvents, WithHeadings
{
    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function __construct(private array $rows) {}

    /**
     * @return Collection<int, array{string, string, string, string, string, string}>
     */
    public function collection(): Collection
    {
        return collect($this->rows)->map(static fn (array $r): array => [
            (string) $r['date'],
            (string) $r['description'],
            (string) $r['badge'],
            (string) $r['method'],
            (string) $r['by'],
            (string) $r['signedAmount'],
        ]);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            __('finance::messages.table.date'),
            __('finance::messages.table.description'),
            __('finance::messages.table.item_source'),
            __('finance::messages.table.method'),
            __('finance::messages.table.by'),
            __('finance::messages.table.amount'),
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => static function (BeforeSheet $event): void {
                if (Locale::current() === 'ar') {
                    $event->sheet->getDelegate()->setRightToLeft(true);
                }
            },
        ];
    }
}
