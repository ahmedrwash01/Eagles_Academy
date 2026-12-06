<?php

declare(strict_types=1);

namespace App\Modules\Trips\Models;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Models\Player;
use App\Modules\Trips\Database\Factories\TripRegistrationFactory;
use App\Modules\Trips\Enums\RegistrationSource;
use App\Modules\Trips\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $trip_id
 * @property int $player_id
 * @property string $amount
 * @property RegistrationSource $source
 * @property RegistrationStatus $status
 * @property int|null $payment_id
 * @property Carbon $registered_at
 * @property Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property-read Trip $trip
 * @property-read Player $player
 * @property-read Payment|null $payment
 */
final class TripRegistration extends Model
{
    /** @use HasFactory<TripRegistrationFactory> */
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'player_id',
        'amount',
        'source',
        'status',
        'payment_id',
        'registered_at',
        'cancelled_at',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'source' => RegistrationSource::class,
            'status' => RegistrationStatus::class,
            'registered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function newFactory(): TripRegistrationFactory
    {
        return TripRegistrationFactory::new();
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
