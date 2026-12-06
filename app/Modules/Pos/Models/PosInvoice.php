<?php

declare(strict_types=1);

namespace App\Modules\Pos\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $shift_id
 * @property string $number
 * @property string $customer_type
 * @property int|null $player_id
 * @property string|null $customer_name
 * @property InvoiceStatus $status
 * @property string $subtotal
 * @property DiscountType $discount_type
 * @property string $discount_amount
 * @property string|null $discount_reason
 * @property string $total
 * @property PaymentMethod|null $payment_method
 * @property int|null $payment_account_id
 * @property string|null $amount_received
 * @property string|null $change_given
 * @property Carbon|null $held_at
 * @property Carbon|null $paid_at
 * @property int $created_by
 * @property Carbon|null $returned_at
 * @property int|null $returned_by
 * @property int|null $return_approved_by
 * @property string|null $return_reason
 * @property int|null $return_shift_id
 */
final class PosInvoice extends Model
{
    use BelongsToBranch;

    /** @var list<string> */
    protected $fillable = [
        'branch_id', 'shift_id', 'number', 'customer_type', 'player_id', 'customer_name',
        'status', 'subtotal', 'discount_type', 'discount_amount', 'discount_reason', 'total',
        'payment_method', 'payment_account_id', 'amount_received', 'change_given', 'held_at', 'paid_at', 'created_by',
        'returned_at', 'returned_by', 'return_approved_by', 'return_reason', 'return_shift_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'subtotal' => 'decimal:2',
            'discount_type' => DiscountType::class,
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'amount_received' => 'decimal:2',
            'change_given' => 'decimal:2',
            'held_at' => 'datetime',
            'paid_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PosShift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(PosShift::class, 'shift_id');
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function returnApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'return_approved_by');
    }

    /** @return HasMany<PosInvoiceLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PosInvoiceLine::class, 'invoice_id');
    }

    /** @return BelongsTo<PaymentAccount, $this> */
    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class, 'payment_account_id');
    }
}
