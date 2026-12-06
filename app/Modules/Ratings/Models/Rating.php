<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Database\Factories\RatingFactory;
use App\Modules\Shared\Enums\RecordedVia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $player_id
 * @property int|null $coach_id
 * @property Carbon $period
 * @property string $average
 * @property string|null $note
 * @property RecordedVia $recorded_via
 * @property int|null $updated_by
 * @property Carbon|null $published_at
 */
final class Rating extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<RatingFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'player_id',
        'coach_id',
        'period',
        'average',
        'note',
        'recorded_via',
        'updated_by',
        'published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'average' => 'decimal:1',
            'recorded_via' => RecordedVia::class,
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<Coach, $this> */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return HasMany<RatingScore, $this> */
    public function scores(): HasMany
    {
        return $this->hasMany(RatingScore::class);
    }

    protected static function newFactory(): RatingFactory
    {
        return RatingFactory::new();
    }
}
