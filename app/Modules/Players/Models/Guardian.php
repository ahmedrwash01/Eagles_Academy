<?php

declare(strict_types=1);

namespace App\Modules\Players\Models;

use App\Modules\Players\Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $address
 * @property string|null $password
 * @property bool $must_change_password
 */
final class Guardian extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<GuardianFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'phone',
        'address',
        'password',
        'must_change_password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Player, $this>
     */
    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    protected static function newFactory(): GuardianFactory
    {
        return GuardianFactory::new();
    }
}
