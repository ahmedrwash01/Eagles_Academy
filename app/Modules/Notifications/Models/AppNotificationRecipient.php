<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Modules\Notifications\Enums\PushStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $notification_id
 * @property string $recipient_type
 * @property int $recipient_id
 * @property string $locale
 * @property PushStatus $push_status
 * @property string|null $push_error
 * @property Carbon|null $delivered_at
 * @property Carbon|null $read_at
 * @property-read AppNotification $notification
 */
final class AppNotificationRecipient extends Model
{
    protected $table = 'app_notification_recipients';

    protected $fillable = [
        'notification_id',
        'recipient_type',
        'recipient_id',
        'locale',
        'push_status',
        'push_error',
        'delivered_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'push_status' => PushStatus::class,
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AppNotification, $this> */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(AppNotification::class, 'notification_id');
    }
}
