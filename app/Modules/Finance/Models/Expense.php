<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Finance\Database\Factories\ExpenseFactory;
use App\Modules\Finance\Enums\PaidFrom;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $expense_category_id
 * @property string $amount
 * @property Carbon $spent_on
 * @property string $description
 * @property PaidFrom $paid_from
 * @property int|null $payment_account_id
 * @property string|null $receipt_path
 * @property int $recorded_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 * @property Carbon|null $deleted_at
 */
final class Expense extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'expense_category_id',
        'amount',
        'spent_on',
        'description',
        'paid_from',
        'payment_account_id',
        'receipt_path',
        'recorded_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'spent_on' => 'date',
            'paid_from' => PaidFrom::class,
        ];
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<PaymentAccount, $this> */
    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class, 'payment_account_id');
    }

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }
}
