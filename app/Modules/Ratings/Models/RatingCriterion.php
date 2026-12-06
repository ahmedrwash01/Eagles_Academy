<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Models;

use App\Modules\Ratings\Database\Factories\RatingCriterionFactory;
use App\Modules\Shared\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property-read string $name
 * @property int $min_score
 * @property int $max_score
 * @property int $sort_order
 * @property Carbon|null $archived_at
 */
final class RatingCriterion extends Model
{
    /** @use HasFactory<RatingCriterionFactory> */
    use HasFactory;

    use HasLocalizedName;

    protected $table = 'rating_criteria';

    /** @var list<string> */
    protected $fillable = [
        'name_ar',
        'name_en',
        'min_score',
        'max_score',
        'sort_order',
        'archived_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'min_score' => 'integer',
            'max_score' => 'integer',
            'sort_order' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /** @return HasMany<RatingScore, $this> */
    public function scores(): HasMany
    {
        return $this->hasMany(RatingScore::class, 'criterion_id');
    }

    protected static function newFactory(): RatingCriterionFactory
    {
        return RatingCriterionFactory::new();
    }
}
