<?php

declare(strict_types=1);

namespace App\Modules\Players\Models;

use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Players\Database\Factories\PlayerTransferFactory;
use App\Modules\Players\Enums\TransferType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $player_id
 * @property TransferType $type
 * @property string $title
 * @property string|null $details
 * @property Carbon $occurred_on
 * @property int|null $from_team_id
 * @property int|null $to_team_id
 * @property int|null $created_by
 */
final class PlayerTransfer extends Model
{
    /** @use HasFactory<PlayerTransferFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'player_id',
        'type',
        'title',
        'details',
        'occurred_on',
        'from_team_id',
        'to_team_id',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransferType::class,
            'occurred_on' => 'date',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function fromTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'from_team_id');
    }

    /** @return BelongsTo<Team, $this> */
    public function toTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'to_team_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected static function newFactory(): PlayerTransferFactory
    {
        return PlayerTransferFactory::new();
    }
}
