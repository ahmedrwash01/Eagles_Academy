<?php

declare(strict_types=1);

namespace App\Modules\Training\Models;

use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\Training\Database\Factories\TrainingSessionFactory;
use App\Modules\Training\Enums\SessionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int|null $team_id
 * @property int $coach_id
 * @property int|null $pitch_id
 * @property int|null $player_id
 * @property int|null $private_booking_id
 * @property int|null $sequence
 * @property SessionType $type
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 */
final class TrainingSession extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<TrainingSessionFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'team_id',
        'coach_id',
        'pitch_id',
        'player_id',
        'private_booking_id',
        'sequence',
        'type',
        'starts_at',
        'ends_at',
        'cancelled_at',
        'cancelled_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SessionType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeNotCancelled(Builder $query): Builder
    {
        return $query->whereNull('cancelled_at');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return BelongsTo<Coach, $this>
     */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    /**
     * @return BelongsTo<Pitch, $this>
     */
    public function pitch(): BelongsTo
    {
        return $this->belongsTo(Pitch::class);
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * @return BelongsTo<PrivateBooking, $this>
     */
    public function privateBooking(): BelongsTo
    {
        return $this->belongsTo(PrivateBooking::class);
    }

    protected static function newFactory(): TrainingSessionFactory
    {
        return TrainingSessionFactory::new();
    }
}
