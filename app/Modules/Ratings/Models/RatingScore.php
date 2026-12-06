<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Models;

use App\Modules\Ratings\Database\Factories\RatingScoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $rating_id
 * @property int $criterion_id
 * @property int $score
 */
final class RatingScore extends Model
{
    /** @use HasFactory<RatingScoreFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'rating_id',
        'criterion_id',
        'score',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
        ];
    }

    /** @return BelongsTo<Rating, $this> */
    public function rating(): BelongsTo
    {
        return $this->belongsTo(Rating::class);
    }

    /** @return BelongsTo<RatingCriterion, $this> */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(RatingCriterion::class, 'criterion_id');
    }

    protected static function newFactory(): RatingScoreFactory
    {
        return RatingScoreFactory::new();
    }
}
