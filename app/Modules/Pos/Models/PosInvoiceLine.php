<?php

declare(strict_types=1);

namespace App\Modules\Pos\Models;

use App\Modules\Billing\Models\Payment;
use App\Modules\Pos\Enums\SaleKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $invoice_id
 * @property SaleKind $kind
 * @property int|null $item_id
 * @property int|null $size
 * @property int $quantity
 * @property string $unit_price
 * @property string $gross_total
 * @property string $discount_share
 * @property string $net_total
 * @property string $title_ar
 * @property string $title_en
 * @property array<string, mixed>|null $meta
 * @property int|null $payment_id
 */
final class PosInvoiceLine extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'invoice_id', 'kind', 'item_id', 'size', 'quantity', 'unit_price',
        'gross_total', 'discount_share', 'net_total', 'title_ar', 'title_en', 'meta', 'payment_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => SaleKind::class,
            'size' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'gross_total' => 'decimal:2',
            'discount_share' => 'decimal:2',
            'net_total' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<PosInvoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PosInvoice::class, 'invoice_id');
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
