<?php

declare(strict_types=1);

namespace App\Modules\Ratings\Models;

use App\Modules\Coaches\Models\Coach;
use App\Modules\Ratings\Database\Factories\RatingReminderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $coach_id
 * @property Carbon $period
 * @property Carbon $last_reminded_at
 */
final class RatingReminder extends Model
{
    /** @use HasFactory<RatingReminderFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'coach_id',
        'period',
        'last_reminded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'last_reminded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Coach, $this> */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    protected static function newFactory(): RatingReminderFactory
    {
        return RatingReminderFactory::new();
    }
}
