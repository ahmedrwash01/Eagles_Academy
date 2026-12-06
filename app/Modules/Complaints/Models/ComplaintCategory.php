<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Models;

use App\Modules\Complaints\Database\Factories\ComplaintCategoryFactory;
use App\Modules\Shared\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $name
 * @property int $sort_order
 * @property Carbon|null $archived_at
 */
final class ComplaintCategory extends Model
{
    /** @use HasFactory<ComplaintCategoryFactory> */
    use HasFactory;

    use HasLocalizedName;

    protected $fillable = [
        'name_ar',
        'name_en',
        'sort_order',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ComplaintCategoryFactory
    {
        return ComplaintCategoryFactory::new();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'category_id');
    }
}
