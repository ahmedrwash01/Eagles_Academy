<?php

declare(strict_types=1);

namespace App\Modules\Training\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Shared\Support\Concerns\HasLocalizedName;
use App\Modules\Training\Database\Factories\PitchFactory;
use App\Modules\Training\Enums\PitchFormat;
use App\Modules\Training\Enums\PitchSurface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $name_ar
 * @property string $name_en
 * @property-read string $name
 * @property PitchSurface $surface
 * @property PitchFormat $size
 * @property bool $is_owned
 * @property string|null $hourly_rent
 * @property bool $has_lighting
 */
final class Pitch extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<PitchFactory> */
    use HasFactory;

    use HasLocalizedName;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'name_ar',
        'name_en',
        'surface',
        'size',
        'is_owned',
        'hourly_rent',
        'has_lighting',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'surface' => PitchSurface::class,
            'size' => PitchFormat::class,
            'is_owned' => 'boolean',
            'hourly_rent' => 'decimal:2',
            'has_lighting' => 'boolean',
        ];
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

    protected static function newFactory(): PitchFactory
    {
        return PitchFactory::new();
    }
}
