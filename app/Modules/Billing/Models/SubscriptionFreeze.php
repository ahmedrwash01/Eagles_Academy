<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Database\Factories\SubscriptionFreezeFactory;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $subscription_id
 * @property int $player_id
 * @property FreezeReason $reason
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property Carbon|null $ended_at
 * @property int|null $created_by
 */
final class SubscriptionFreeze extends Model
{
    /** @use HasFactory<SubscriptionFreezeFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'subscription_id',
        'player_id',
        'reason',
        'starts_on',
        'ends_on',
        'ended_at',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'reason' => FreezeReason::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'ended_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected static function newFactory(): SubscriptionFreezeFactory
    {
        return SubscriptionFreezeFactory::new();
    }
}
