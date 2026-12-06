<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Database\Factories\SubscriptionFactory;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $player_id
 * @property int $plan_id
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property Carbon $due_on
 * @property string $amount
 * @property string $discount_amount
 * @property SubscriptionStatus $status
 * @property string|null $frozen_from_status
 * @property int|null $payment_id
 * @property Carbon|null $last_reminded_at
 * @property Carbon|null $reminded_before_at
 * @property Carbon|null $reminded_due_at
 */
final class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'player_id',
        'plan_id',
        'period_start',
        'period_end',
        'due_on',
        'amount',
        'discount_amount',
        'status',
        'frozen_from_status',
        'payment_id',
        'last_reminded_at',
        'reminded_before_at',
        'reminded_due_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_on' => 'date',
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'status' => SubscriptionStatus::class,
            'last_reminded_at' => 'datetime',
            'reminded_before_at' => 'datetime',
            'reminded_due_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SubscriptionFreeze, $this>
     */
    public function freezes(): HasMany
    {
        return $this->hasMany(SubscriptionFreeze::class);
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * @return BelongsTo<SubscriptionPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    protected static function newFactory(): SubscriptionFactory
    {
        return SubscriptionFactory::new();
    }
}
