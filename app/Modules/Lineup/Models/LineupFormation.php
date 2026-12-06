<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Models;

use App\Modules\Lineup\Enums\Formation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * @property int $id
 * @property string $name
 * @property list<int> $line_counts
 * @property bool $is_active
 * @property int $sort_order
 */
final class LineupFormation extends Model
{
    protected $table = 'formations';

    protected $fillable = [
        'name',
        'line_counts',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'line_counts' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return list<int>|null
     */
    public static function parsePattern(string $pattern): ?array
    {
        $clean = trim($pattern);
        if (preg_match('/^[1-9](?:-[1-9]){1,4}$/', $clean) !== 1) {
            return null;
        }

        $parts = array_map('intval', explode('-', $clean));
        $sum = array_sum($parts);

        // Coaches enter outfield formation like "5-3-2" or "4-1-4-1" (sum = 10 -> prepend 1 GK).
        if ($sum === 10) {
            return array_merge([1], $parts);
        }

        return null;
    }

    /**
     * @return Collection<int, self>
     */
    public static function activeList(): Collection
    {
        if (! Schema::hasTable('formations')) {
            return new Collection;
        }

        return self::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public static function validNames(): array
    {
        $dbNames = self::activeList()->pluck('name')->all();
        if ($dbNames !== []) {
            return array_values(array_unique(array_merge($dbNames, array_column(Formation::cases(), 'value'))));
        }

        return array_column(Formation::cases(), 'value');
    }
}
