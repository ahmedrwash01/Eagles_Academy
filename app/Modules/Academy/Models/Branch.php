<?php

declare(strict_types=1);

namespace App\Modules\Academy\Models;

use App\Modules\Academy\Database\Factories\BranchFactory;
use App\Modules\Shared\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property-read string $name
 * @property int $sort_order
 * @property string|null $phone
 * @property bool $is_active
 */
final class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    use HasLocalizedName;

    /** @var list<string> */
    protected $fillable = [
        'name_ar',
        'name_en',
        'sort_order',
        'phone',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): BranchFactory
    {
        return BranchFactory::new();
    }
}
