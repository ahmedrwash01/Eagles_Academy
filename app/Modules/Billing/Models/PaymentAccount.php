<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Database\Factories\PaymentAccountFactory;
use App\Modules\Billing\Enums\PaymentAccountType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $branch_id
 * @property PaymentAccountType $type
 * @property string $provider_label
 * @property string $account_name
 * @property string $account_identifier
 * @property array<string, mixed>|null $extra
 * @property string|null $instructions_ar
 * @property string|null $instructions_en
 * @property string|null $qr_image_path
 * @property bool $is_active
 * @property bool $show_in_app
 * @property int $sort_order
 * @property int $created_by
 */
final class PaymentAccount extends Model
{
    /** @use HasFactory<PaymentAccountFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'type',
        'provider_label',
        'account_name',
        'account_identifier',
        'extra',
        'instructions_ar',
        'instructions_en',
        'qr_image_path',
        'is_active',
        'show_in_app',
        'sort_order',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'type' => PaymentAccountType::class,
            'extra' => 'array',
            'is_active' => 'boolean',
            'show_in_app' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function newFactory(): PaymentAccountFactory
    {
        return PaymentAccountFactory::new();
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        if ($branchId === null) {
            return $query;
        }

        return $query->where(static function (Builder $sub) use ($branchId): void {
            $sub->whereNull('branch_id')->orWhere('branch_id', $branchId);
        });
    }

    public function canBeManagedBy(User $user): bool
    {
        return $user->is_owner || $this->branch_id === $user->branch_id;
    }

    public function qrUrl(): ?string
    {
        return $this->qr_image_path !== null ? Storage::disk('public')->url($this->qr_image_path) : null;
    }
}
