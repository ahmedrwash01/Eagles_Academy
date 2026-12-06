<?php

declare(strict_types=1);

namespace App\Modules\Pos\Queries;

use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;
use Illuminate\Pagination\LengthAwarePaginator;

final class InvoicesList
{
    /**
     * @return array{invoices: LengthAwarePaginator<int, PosInvoice>, counts: array{all: int, returned: int, held: int}}
     */
    public function forShift(PosShift $shift, string $tab = 'all', int $perPage = 15): array
    {
        $base = PosInvoice::query()->where('shift_id', $shift->id);

        $counts = [
            'all' => (clone $base)->where('status', '!=', InvoiceStatus::Cancelled)->count(),
            'returned' => (clone $base)->where('status', InvoiceStatus::Returned)->count(),
            'held' => (clone $base)->where('status', InvoiceStatus::Held)->count(),
        ];

        $invoices = (clone $base)
            ->with(['player:id,name', 'lines', 'returnApprover:id,name'])
            ->when($tab === 'returned', static fn ($q) => $q->where('status', InvoiceStatus::Returned))
            ->when($tab === 'held', static fn ($q) => $q->where('status', InvoiceStatus::Held))
            ->when($tab === 'all', static fn ($q) => $q->where('status', '!=', InvoiceStatus::Cancelled))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return ['invoices' => $invoices, 'counts' => $counts];
    }
}
