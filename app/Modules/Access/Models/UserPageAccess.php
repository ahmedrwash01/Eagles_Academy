<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Modules\Access\Enums\PageKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property PageKey $page
 */
final class UserPageAccess extends Model
{
    protected $table = 'user_page_access';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'page',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page' => PageKey::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
