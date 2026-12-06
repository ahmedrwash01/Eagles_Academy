<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Enums\MovementReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $size
 * @property int $quantity
 * @property MovementReason $reason
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property int|null $created_by
 * @property Carbon $created_at
 */
final class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'inventory_movements';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'size',
        'quantity',
        'reason',
        'reference_type',
        'reference_id',
        'created_by',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'quantity' => 'integer',
            'reason' => MovementReason::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<InventoryProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(InventoryProduct::class, 'product_id');
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
