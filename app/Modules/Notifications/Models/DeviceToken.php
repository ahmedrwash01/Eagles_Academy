<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $owner_type
 * @property int $owner_id
 * @property string $token
 * @property string $platform
 * @property string $locale
 */
final class DeviceToken extends Model
{
    protected $table = 'device_tokens';

    protected $fillable = [
        'owner_type',
        'owner_id',
        'token',
        'platform',
        'locale',
        'last_seen_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
