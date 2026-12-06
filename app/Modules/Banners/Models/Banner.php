<?php

declare(strict_types=1);

namespace App\Modules\Banners\Models;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Banners\Database\Factories\BannerFactory;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Billing\Models\Payment;
use App\Modules\Shared\Support\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $image_path
 * @property string $title_ar
 * @property string|null $title_en
 * @property string $subtitle_ar
 * @property string|null $subtitle_en
 * @property BannerTarget $target_type
 * @property int|null $target_id
 * @property string|null $target_value
 * @property BannerAudience $audience
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property string|null $advertiser
 * @property string|null $ad_value
 * @property int|null $payment_id
 * @property bool $is_visible
 * @property int $sort_order
 * @property int $views_count
 * @property int $clicks_count
 * @property int $created_by
 * @property int|null $updated_by
 * @property int|null $branch_id
 * @property-read string $title
 * @property-read string $subtitle
 * @property-read Payment|null $payment
 */
final class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    use HasLocalizedAttributes;
    use SoftDeletes;

    protected $fillable = [
        'image_path', 'title_ar', 'title_en', 'subtitle_ar', 'subtitle_en',
        'target_type', 'target_id', 'target_value', 'audience',
        'starts_on', 'ends_on', 'advertiser', 'ad_value', 'payment_id',
        'is_visible', 'sort_order', 'views_count', 'clicks_count',
        'created_by', 'updated_by', 'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'target_type' => BannerTarget::class,
            'target_id' => 'integer',
            'audience' => BannerAudience::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'ad_value' => 'decimal:2',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
            'views_count' => 'integer',
            'clicks_count' => 'integer',
            'branch_id' => 'integer',
        ];
    }

    protected static function newFactory(): BannerFactory
    {
        return BannerFactory::new();
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function canBeManagedBy(User $user): bool
    {
        return $user->is_owner || $this->branch_id === $user->branch_id;
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('title'));
    }

    protected function subtitle(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('subtitle'));
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
