<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Content\Database\Factories\NewsPostFactory;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Shared\Support\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $title_ar
 * @property string|null $title_en
 * @property string $body_ar
 * @property string|null $body_en
 * @property NewsCategory $category
 * @property string|null $image_path
 * @property NewsStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property bool $notify_on_publish
 * @property Carbon|null $notified_at
 * @property int $views_count
 * @property int|null $author_id
 * @property int|null $branch_id
 * @property-read string $title
 * @property-read string $body
 */
final class NewsPost extends Model
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory;

    use HasLocalizedAttributes;
    use SoftDeletes;

    protected $fillable = [
        'title_ar',
        'title_en',
        'body_ar',
        'body_en',
        'category',
        'image_path',
        'status',
        'published_at',
        'notify_on_publish',
        'notified_at',
        'views_count',
        'author_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'category' => NewsCategory::class,
            'status' => NewsStatus::class,
            'published_at' => 'datetime',
            'notify_on_publish' => 'boolean',
            'notified_at' => 'datetime',
            'views_count' => 'integer',
            'branch_id' => 'integer',
        ];
    }

    protected static function newFactory(): NewsPostFactory
    {
        return NewsPostFactory::new();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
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

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', NewsStatus::Published->value);
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('title'));
    }

    protected function body(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('body'));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path !== null ? Storage::disk('public')->url($this->image_path) : null;
    }
}
