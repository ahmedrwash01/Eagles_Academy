<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $size
 * @property int $quantity
 */
final class StockLevel extends Model
{
    protected $table = 'inventory_stock_levels';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'size',
        'quantity',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<InventoryProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(InventoryProduct::class, 'product_id');
    }
}
