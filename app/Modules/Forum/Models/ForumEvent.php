<?php

declare(strict_types=1);

namespace App\Modules\Forum\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Forum\Database\Factories\ForumEventFactory;
use App\Modules\Forum\Enums\EventStatus;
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
 * @property int $branch_id
 * @property string $title_ar
 * @property string|null $title_en
 * @property string $description_ar
 * @property string|null $description_en
 * @property string $location_ar
 * @property string|null $location_en
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property string|null $cover_image_path
 * @property EventStatus $status
 * @property bool $notify_on_publish
 * @property Carbon|null $notified_at
 * @property int|null $created_by
 * @property-read string $title
 * @property-read string $description
 * @property-read string $location
 */
final class ForumEvent extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<ForumEventFactory> */
    use HasFactory;

    use HasLocalizedAttributes;
    use SoftDeletes;

    protected $fillable = [
        'branch_id',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'location_ar',
        'location_en',
        'starts_at',
        'ends_at',
        'cover_image_path',
        'status',
        'notify_on_publish',
        'notified_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => EventStatus::class,
            'notify_on_publish' => 'boolean',
            'notified_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ForumEventFactory
    {
        return ForumEventFactory::new();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('title'));
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('description'));
    }

    protected function location(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('location'));
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image_path !== null ? Storage::disk('public')->url($this->cover_image_path) : null;
    }
}
