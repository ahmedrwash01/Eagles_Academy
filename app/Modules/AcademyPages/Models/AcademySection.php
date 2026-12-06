<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Models;

use App\Modules\AcademyPages\Database\Factories\AcademySectionFactory;
use App\Modules\Access\Models\User;
use App\Modules\Shared\Support\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property string|null $title_ar
 * @property string|null $title_en
 * @property string|null $description_ar
 * @property string|null $description_en
 * @property string|null $body_ar
 * @property string|null $body_en
 * @property string $cta_kind
 * @property string|null $cta_value
 * @property bool $is_visible
 * @property int|null $updated_by
 * @property Carbon|null $updated_at
 * @property-read string $title
 * @property-read string $description
 * @property-read string $body
 * @property-read User|null $editor
 */
final class AcademySection extends Model
{
    /** @use HasFactory<AcademySectionFactory> */
    use HasFactory;

    use HasLocalizedAttributes;

    protected $fillable = [
        'key',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'body_ar',
        'body_en',
        'cta_kind',
        'cta_value',
        'is_visible',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    protected static function newFactory(): AcademySectionFactory
    {
        return AcademySectionFactory::new();
    }

    /** @return HasMany<AcademyItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(AcademyItem::class, 'section_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('title'));
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('description'));
    }

    protected function body(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('body'));
    }
}
