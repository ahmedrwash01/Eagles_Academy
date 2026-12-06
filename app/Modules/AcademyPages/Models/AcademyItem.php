<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Models;

use App\Modules\AcademyPages\Database\Factories\AcademyItemFactory;
use App\Modules\Access\Models\User;
use App\Modules\Shared\Support\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $section_id
 * @property int $sort_order
 * @property string|null $title_ar
 * @property string|null $title_en
 * @property string|null $subtitle_ar
 * @property string|null $subtitle_en
 * @property string|null $image_path
 * @property array<string, mixed>|null $data
 * @property int|null $updated_by
 * @property-read AcademySection $section
 * @property-read string $title
 * @property-read string $subtitle
 */
final class AcademyItem extends Model
{
    /** @use HasFactory<AcademyItemFactory> */
    use HasFactory;

    use HasLocalizedAttributes;

    protected $fillable = [
        'section_id',
        'sort_order',
        'title_ar',
        'title_en',
        'subtitle_ar',
        'subtitle_en',
        'image_path',
        'data',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'data' => 'array',
        ];
    }

    protected static function newFactory(): AcademyItemFactory
    {
        return AcademyItemFactory::new();
    }

    /** @return BelongsTo<AcademySection, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(AcademySection::class, 'section_id');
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

    protected function subtitle(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('subtitle'));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path !== null ? Storage::disk('public')->url($this->image_path) : null;
    }
}
