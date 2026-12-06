<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Database\Factories\UserFactory;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property int|null $branch_id
 * @property string $name
 * @property string $username
 * @property string $password
 * @property string|null $job_title
 * @property string|null $locale
 * @property string|null $phone
 * @property bool $is_owner
 * @property bool $is_active
 * @property bool $must_change_password
 * @property Carbon|null $password_changed_at
 * @property Carbon|null $last_login_at
 */
final class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'branch_id' => null,
        'job_title' => null,
        'is_owner' => false,
        'is_active' => true,
        'must_change_password' => false,
        'remember_token' => null,
    ];

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'name',
        'username',
        'password',
        'job_title',
        'phone',
        'is_owner',
        'is_active',
        'must_change_password',
        'password_changed_at',
        'last_login_at',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_owner' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return HasOne<Coach, $this> */
    public function coach(): HasOne
    {
        return $this->hasOne(Coach::class, 'user_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, self $actor): Builder
    {
        if ($actor->is_owner) {
            return $query;
        }

        return $query->where('is_owner', false)->where('branch_id', $actor->branch_id);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<UserPageAccess, $this>
     */
    public function pageAccesses(): HasMany
    {
        return $this->hasMany(UserPageAccess::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return '?';
        }

        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1));
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
