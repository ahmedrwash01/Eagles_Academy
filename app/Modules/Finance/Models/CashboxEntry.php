<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Finance\Enums\CashboxEntryKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $amount
 * @property CashboxEntryKind $kind
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property string|null $note
 * @property int|null $created_by
 * @property Carbon $occurred_at
 */
final class CashboxEntry extends Model
{
    use BelongsToBranch;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'amount',
        'kind',
        'reference_type',
        'reference_id',
        'note',
        'created_by',
        'occurred_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'kind' => CashboxEntryKind::class,
            'occurred_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
