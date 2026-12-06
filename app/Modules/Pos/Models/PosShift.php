<?php

declare(strict_types=1);

namespace App\Modules\Pos\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $cashier_id
 * @property Carbon $opened_at
 * @property string $opening_balance
 * @property Carbon|null $closed_at
 * @property int|null $closed_by
 * @property string|null $expected_cash
 * @property string|null $counted_cash
 * @property string|null $difference
 * @property string|null $close_note
 */
final class PosShift extends Model
{
    use BelongsToBranch;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'cashier_id',
        'opened_at',
        'opening_balance',
        'closed_at',
        'closed_by',
        'expected_cash',
        'counted_cash',
        'difference',
        'close_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'opening_balance' => 'decimal:2',
            'closed_at' => 'datetime',
            'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return HasMany<PosInvoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(PosInvoice::class, 'shift_id');
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }
}
