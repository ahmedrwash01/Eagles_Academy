<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Shared\Support\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $branch_id
 * @property string $kind
 * @property string|null $rule_key
 * @property NotificationType $type
 * @property string $title_ar
 * @property string|null $title_en
 * @property string $body_ar
 * @property string|null $body_en
 * @property string $target_type
 * @property int|null $target_id
 * @property string|null $target_value
 * @property string $audience_type
 * @property array<string, mixed>|null $audience_ref
 * @property array{key: string, params: array<string, mixed>} $audience_label
 * @property NotificationStatus $status
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $sent_at
 * @property int $recipients_count
 * @property int|null $created_by
 * @property string|null $dedupe_key
 * @property-read string $title
 * @property-read string $body
 */
final class AppNotification extends Model
{
    use BelongsToBranch;
    use HasLocalizedAttributes;

    protected $table = 'app_notifications';

    protected $fillable = [
        'branch_id', 'kind', 'rule_key', 'type',
        'title_ar', 'title_en', 'body_ar', 'body_en',
        'target_type', 'target_id', 'target_value',
        'audience_type', 'audience_ref', 'audience_label',
        'status', 'scheduled_at', 'sent_at', 'recipients_count',
        'created_by', 'dedupe_key', 'subject_type', 'subject_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
            'status' => NotificationStatus::class,
            'audience_ref' => 'array',
            'audience_label' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'recipients_count' => 'integer',
            'target_id' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<AppNotificationRecipient, $this> */
    public function recipients(): HasMany
    {
        return $this->hasMany(AppNotificationRecipient::class, 'notification_id');
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function resolvedRoute(): string
    {
        return match ($this->target_type) {
            'news' => $this->target_id !== null ? '/news/'.$this->target_id : '/news',
            'trip' => $this->target_id !== null ? '/trips/'.$this->target_id : '/trips',
            'event' => $this->target_id !== null ? '/events/'.$this->target_id : '/events',
            'complaint' => $this->target_id !== null ? '/complaints/'.$this->target_id : '/complaints',
            'player' => $this->target_id !== null ? '/players/'.$this->target_id : '',
            'app_screen' => $this->target_value !== null && $this->target_value !== ''
                ? '/'.ltrim($this->target_value, '/')
                : '/notifications',
            'academy_section' => $this->target_value !== null && $this->target_value !== ''
                ? '/academy/'.ltrim($this->target_value, '/')
                : '',
            'link', 'route' => (string) ($this->target_value ?? ''),
            default => (string) ($this->target_value ?? ''),
        };
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('title'));
    }

    protected function body(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('body'));
    }
}
