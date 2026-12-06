<?php

declare(strict_types=1);

namespace App\Modules\Academy\Models;

use App\Modules\Academy\Database\Factories\CompetitionFactory;
use App\Modules\Shared\Support\Concerns\HasLocalizedName;
use App\Modules\Tournaments\Models\CompetitionStanding;
use App\Modules\Tournaments\Models\CompetitionTransfer;
use App\Modules\Training\Models\Fixture;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string|null $season
 * @property string $status
 * @property bool $is_published
 * @property-read string $name
 */
final class Competition extends Model
{
    /** @use HasFactory<CompetitionFactory> */
    use HasFactory;

    use HasLocalizedName;

    /** @var list<string> */
    protected $fillable = [
        'name_ar',
        'name_en',
        'season',
        'status',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class);
    }

    /** @return HasMany<CompetitionStanding, $this> */
    public function standings(): HasMany
    {
        return $this->hasMany(CompetitionStanding::class);
    }

    /** @return HasMany<CompetitionTransfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(CompetitionTransfer::class)->orderByDesc('transferred_on')->orderByDesc('id');
    }

    /** @return HasMany<Fixture, $this> */
    public function fixtures(): HasMany
    {
        return $this->hasMany(Fixture::class);
    }

    protected static function newFactory(): CompetitionFactory
    {
        return CompetitionFactory::new();
    }
}
