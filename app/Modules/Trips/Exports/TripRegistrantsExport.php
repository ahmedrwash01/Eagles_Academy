<?php

declare(strict_types=1);

namespace App\Modules\Trips\Exports;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Shared\Support\Locale;
use App\Modules\Trips\Models\TripRegistration;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

final class TripRegistrantsExport implements FromCollection, WithEvents, WithHeadings
{
    /** @param Collection<int, TripRegistration> $registrations */
    public function __construct(
        private readonly Collection $registrations,
    ) {}

    public function collection(): Collection
    {
        return $this->registrations->map(static function (TripRegistration $reg): array {
            $paid = $reg->payment !== null && $reg->payment->status === PaymentStatus::Confirmed;

            return [
                $reg->player->name,
                $reg->player->guardian->phone ?? '',
                $reg->registered_at->format('Y-m-d H:i'),
                $reg->source->label(),
                $reg->status->label(),
                $paid ? __('trips::messages.payment.paid') : __('trips::messages.payment.unpaid'),
                (string) $reg->amount,
            ];
        });
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            __('trips::messages.export.player'),
            __('trips::messages.export.phone'),
            __('trips::messages.export.registered_at'),
            __('trips::messages.export.source'),
            __('trips::messages.export.status'),
            __('trips::messages.export.payment'),
            __('trips::messages.export.amount'),
        ];
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => static function (AfterSheet $event): void {
                if (Locale::isRtl()) {
                    $event->sheet->getDelegate()->setRightToLeft(true);
                }
            },
        ];
    }
}
