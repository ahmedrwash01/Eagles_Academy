<?php

declare(strict_types=1);

namespace App\Modules\Players\Models;

use App\Modules\Players\Database\Factories\KitDeliveryFactory;
use App\Modules\Players\Enums\KitItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $player_id
 * @property KitItem $item
 * @property Carbon|null $delivered_at
 * @property Carbon|null $available_from
 */
final class KitDelivery extends Model
{
    /** @use HasFactory<KitDeliveryFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'player_id',
        'item',
        'delivered_at',
        'available_from',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item' => KitItem::class,
            'delivered_at' => 'datetime',
            'available_from' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    protected static function newFactory(): KitDeliveryFactory
    {
        return KitDeliveryFactory::new();
    }
}
