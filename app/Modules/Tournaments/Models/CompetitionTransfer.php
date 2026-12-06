<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Models;

use App\Modules\Academy\Models\Competition;
use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $competition_id
 * @property string $player_name
 * @property string $from_club
 * @property string $to_club
 * @property Carbon $transferred_on
 * @property string|null $note
 * @property int|null $created_by
 */
final class CompetitionTransfer extends Model
{
    protected $fillable = [
        'competition_id',
        'player_name',
        'from_club',
        'to_club',
        'transferred_on',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transferred_on' => 'date',
        ];
    }

    /** @return BelongsTo<Competition, $this> */
    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
