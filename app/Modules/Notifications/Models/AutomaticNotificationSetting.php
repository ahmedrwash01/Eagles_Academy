<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $key
 * @property bool $is_enabled
 * @property string|null $title_ar
 * @property string|null $title_en
 * @property string|null $body_ar
 * @property string|null $body_en
 */
final class AutomaticNotificationSetting extends Model
{
    protected $table = 'automatic_notification_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'is_enabled',
        'title_ar',
        'title_en',
        'body_ar',
        'body_en',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }
}
