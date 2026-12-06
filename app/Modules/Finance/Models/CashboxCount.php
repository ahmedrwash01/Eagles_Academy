<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Finance\Database\Factories\CashboxCountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $counted_amount
 * @property string $expected_balance
 * @property string $difference
 * @property string|null $note
 * @property int $counted_by
 * @property Carbon $counted_at
 */
final class CashboxCount extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<CashboxCountFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'counted_amount',
        'expected_balance',
        'difference',
        'note',
        'counted_by',
        'counted_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'counted_amount' => 'decimal:2',
            'expected_balance' => 'decimal:2',
            'difference' => 'decimal:2',
            'counted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    protected static function newFactory(): CashboxCountFactory
    {
        return CashboxCountFactory::new();
    }
}
