<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $owner_type
 * @property int $owner_id
 * @property string $fcm_token
 * @property string $platform
 * @property string $language
 * @property Carbon|null $last_used_at
 */
final class Device extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'owner_type',
        'owner_id',
        'fcm_token',
        'platform',
        'language',
        'last_used_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }
}
