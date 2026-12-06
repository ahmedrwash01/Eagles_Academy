<?php

declare(strict_types=1);

namespace App\Modules\Training\Models;

use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Training\Database\Factories\FixtureFactory;
use App\Modules\Training\Enums\LineupStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $team_id
 * @property string|null $opponent
 * @property int|null $opponent_team_id
 * @property int|null $competition_id
 * @property Carbon $kickoff_at
 * @property int $duration_minutes
 * @property int|null $pitch_id
 * @property string|null $venue_note
 * @property LineupStatus $lineup_status
 * @property string $formation
 * @property int $lineup_version
 * @property Carbon|null $lineup_updated_at
 * @property int|null $lineup_updated_by
 * @property string|null $lineup_updated_via
 * @property Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property int|null $our_score
 * @property int|null $opponent_score
 * @property Carbon|null $result_recorded_at
 */
final class Fixture extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<FixtureFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id', 'team_id', 'opponent', 'opponent_team_id', 'competition_id',
        'kickoff_at', 'duration_minutes', 'pitch_id', 'venue_note',
        'lineup_status', 'formation', 'lineup_version', 'lineup_updated_at',
        'lineup_updated_by', 'lineup_updated_via', 'cancelled_at', 'cancelled_by',
        'our_score', 'opponent_score', 'result_recorded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kickoff_at' => 'datetime',
            'duration_minutes' => 'integer',
            'lineup_status' => LineupStatus::class,
            'lineup_version' => 'integer',
            'lineup_updated_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'our_score' => 'integer',
            'opponent_score' => 'integer',
            'result_recorded_at' => 'datetime',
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

    public function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::instance($this->kickoff_at)->addMinutes($this->duration_minutes);
    }

    public function opponentLabel(): string
    {
        return $this->opponentTeam->name ?? (string) $this->opponent;
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function opponentTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'opponent_team_id');
    }

    /** @return BelongsTo<Competition, $this> */
    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    /** @return BelongsTo<Pitch, $this> */
    public function pitch(): BelongsTo
    {
        return $this->belongsTo(Pitch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function lineupUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lineup_updated_by');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return HasMany<FixtureLineupPlayer, $this> */
    public function lineupPlayers(): HasMany
    {
        return $this->hasMany(FixtureLineupPlayer::class);
    }

    protected static function newFactory(): FixtureFactory
    {
        return FixtureFactory::new();
    }
}
