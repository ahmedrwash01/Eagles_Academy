<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Database\Factories\PaymentFactory;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int|null $player_id
 * @property int|null $plan_id
 * @property int|null $pos_invoice_id
 * @property int|null $payment_account_id
 * @property PaymentPurpose $purpose
 * @property string|null $description
 * @property string $amount
 * @property PaymentMethod $method
 * @property PaymentStatus $status
 * @property PaymentSource $source
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $refunded_at
 * @property int|null $confirmed_by
 * @property int|null $refunded_by
 */
final class Payment extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'player_id',
        'plan_id',
        'pos_invoice_id',
        'payment_account_id',
        'purpose',
        'description',
        'amount',
        'method',
        'status',
        'source',
        'paid_at',
        'submitted_at',
        'expires_at',
        'refunded_at',
        'confirmed_by',
        'refunded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'purpose' => PaymentPurpose::class,
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'source' => PaymentSource::class,
            'paid_at' => 'datetime',
            'submitted_at' => 'datetime',
            'expires_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SubscriptionPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<User, $this> */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /** @return BelongsTo<PaymentAccount, $this> */
    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class, 'payment_account_id');
    }

    /** @return HasMany<PaymentProof, $this> */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->orderByDesc('attempt');
    }

    /** @return HasOne<PaymentProof, $this> */
    public function latestProof(): HasOne
    {
        return $this->hasOne(PaymentProof::class)->latestOfMany('attempt');
    }

    protected static function newFactory(): PaymentFactory
    {
        return PaymentFactory::new();
    }
}
