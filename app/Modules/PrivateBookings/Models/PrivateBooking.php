<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Models\Payment;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Database\Factories\PrivateBookingFactory;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingSource;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $player_id
 * @property int $package_id
 * @property BookingFocus $focus
 * @property BookingSource $source
 * @property BookingStatus $status
 * @property PrivateLocation $location
 * @property int $sessions_total
 * @property string $amount
 * @property int $session_minutes
 * @property int|null $preferred_coach_id
 * @property list<int> $preferred_days
 * @property string|null $preferred_after_time
 * @property string|null $preferred_notes
 * @property int|null $payment_id
 * @property int|null $coach_id
 * @property Carbon|null $confirmed_at
 * @property int|null $confirmed_by
 * @property Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancellation_reason
 */
final class PrivateBooking extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<PrivateBookingFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id', 'player_id', 'package_id', 'focus', 'source', 'status', 'location',
        'sessions_total', 'amount', 'session_minutes', 'preferred_coach_id', 'preferred_days',
        'preferred_after_time', 'preferred_notes', 'payment_id', 'coach_id',
        'confirmed_at', 'confirmed_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'focus' => BookingFocus::class,
            'source' => BookingSource::class,
            'status' => BookingStatus::class,
            'location' => PrivateLocation::class,
            'sessions_total' => 'integer',
            'amount' => 'decimal:2',
            'session_minutes' => 'integer',
            'preferred_days' => 'array',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<PrivatePackage, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(PrivatePackage::class, 'package_id');
    }

    /** @return BelongsTo<Coach, $this> */
    public function preferredCoach(): BelongsTo
    {
        return $this->belongsTo(Coach::class, 'preferred_coach_id');
    }

    /** @return BelongsTo<Coach, $this> */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return HasMany<TrainingSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'private_booking_id');
    }

    protected static function newFactory(): PrivateBookingFactory
    {
        return PrivateBookingFactory::new();
    }
}
