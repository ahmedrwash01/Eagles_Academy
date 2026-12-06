<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Shared\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $name_ar
 * @property string $name_en
 * @property-read string $name
 * @property ProductCategory $category
 * @property string $price
 * @property bool $has_sizes
 * @property KitItem|null $kit_item
 * @property int $low_stock_threshold
 * @property bool $is_active
 */
final class InventoryProduct extends Model
{
    use BelongsToBranch;
    use HasLocalizedName;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'name_ar',
        'name_en',
        'category',
        'price',
        'has_sizes',
        'kit_item',
        'low_stock_threshold',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => ProductCategory::class,
            'price' => 'decimal:2',
            'has_sizes' => 'boolean',
            'kit_item' => KitItem::class,
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<StockLevel, $this> */
    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class, 'product_id');
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'product_id');
    }
}
