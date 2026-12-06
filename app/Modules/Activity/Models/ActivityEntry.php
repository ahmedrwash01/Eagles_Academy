<?php

declare(strict_types=1);

namespace App\Modules\Activity\Models;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed> $params
 * @property string|null $link_route
 * @property array<string, mixed>|null $link_params
 * @property Carbon $occurred_at
 */
final class ActivityEntry extends Model
{
    public $timestamps = false;

    protected $table = 'activity_entries';

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'params',
        'link_route',
        'link_params',
        'occurred_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'link_params' => 'array',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
