<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Models;

use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $fixture_id
 * @property int $player_id
 * @property int|null $slot_index
 * @property int|null $bench_order
 */
final class FixtureLineupPlayer extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'fixture_id',
        'player_id',
        'slot_index',
        'bench_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot_index' => 'integer',
            'bench_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Fixture, $this>
     */
    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
