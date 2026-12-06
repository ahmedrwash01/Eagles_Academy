<?php

declare(strict_types=1);

namespace App\Modules\Academy\Models;

use App\Modules\Academy\Database\Factories\TeamFactory;
use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\Shared\Support\Concerns\HasLocalizedName;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $branch_id
 * @property int|null $coach_id
 * @property int|null $default_pitch_id
 * @property string $name_ar
 * @property string $name_en
 * @property-read string $name
 * @property int|null $birth_year
 * @property int $age_min
 * @property int $age_max
 */
final class Team extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    use HasLocalizedName;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'coach_id',
        'default_pitch_id',
        'name_ar',
        'name_en',
        'birth_year',
        'age_min',
        'age_max',
    ];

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
    public function defaultPitch(): BelongsTo
    {
        return $this->belongsTo(Pitch::class, 'default_pitch_id');
    }

    /**
     * @return BelongsToMany<Competition, $this>
     */
    public function competitions(): BelongsToMany
    {
        return $this->belongsToMany(Competition::class);
    }

    /**
     * @return HasMany<Player, $this>
     */
    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    /**
     * @return HasMany<TrainingSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    /**
     * @return HasMany<Fixture, $this>
     */
    public function fixtures(): HasMany
    {
        return $this->hasMany(Fixture::class);
    }

    protected static function newFactory(): TeamFactory
    {
        return TeamFactory::new();
    }
}
