<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Models;

use App\Modules\PrivateBookings\Database\Factories\PrivatePackageFactory;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property PrivateLocation $location
 * @property int $sessions_count
 * @property string $price
 * @property bool $is_active
 */
final class PrivatePackage extends Model
{
    /** @use HasFactory<PrivatePackageFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'location',
        'sessions_count',
        'price',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'location' => PrivateLocation::class,
            'sessions_count' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): PrivatePackageFactory
    {
        return PrivatePackageFactory::new();
    }
}
