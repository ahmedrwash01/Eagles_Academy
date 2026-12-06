<?php

declare(strict_types=1);

namespace App\Modules\Players\Models;

use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Players\Database\Factories\PlayerFactory;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\Position;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Enums\SuspensionSource;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $guardian_id
 * @property int|null $team_id
 * @property string $name
 * @property Carbon $birth_date
 * @property Position|null $position
 * @property int|null $jersey_number
 * @property int|null $kit_size
 * @property PlayerStatus $status
 * @property bool $can_login
 * @property string|null $player_phone
 * @property string|null $player_password
 * @property bool $player_must_change_password
 * @property RegistrationSource $registered_via
 * @property string|null $health_certificate_path
 * @property Carbon|null $health_certificate_expires_on
 * @property Carbon|null $health_certificate_uploaded_at
 * @property Carbon|null $health_certificate_reviewed_at
 * @property int|null $health_certificate_reviewed_by
 * @property Carbon|null $health_certificate_update_requested_at
 * @property Carbon|null $joined_at
 * @property Carbon|null $activated_at
 * @property Carbon|null $rejected_at
 * @property string|null $rejection_reason
 * @property string|null $suspension_reason
 * @property SuspensionSource|null $suspension_source
 * @property Carbon|null $injured_until
 */
final class Player extends Authenticatable
{
    use BelongsToBranch;

    use HasApiTokens;

    /** @use HasFactory<PlayerFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'guardian_id',
        'team_id',
        'name',
        'birth_date',
        'position',
        'jersey_number',
        'kit_size',
        'status',
        'can_login',
        'player_phone',
        'player_password',
        'player_must_change_password',
        'registered_via',
        'health_certificate_path',
        'health_certificate_expires_on',
        'health_certificate_uploaded_at',
        'health_certificate_reviewed_at',
        'health_certificate_reviewed_by',
        'health_certificate_update_requested_at',
        'joined_at',
        'activated_at',
        'rejected_at',
        'rejection_reason',
        'suspension_reason',
        'suspension_source',
        'injured_until',
    ];

    /** @var list<string> */
    protected $hidden = [
        'player_password',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'position' => Position::class,
            'can_login' => 'boolean',
            'player_password' => 'hashed',
            'player_must_change_password' => 'boolean',
            'health_certificate_expires_on' => 'date',
            'health_certificate_uploaded_at' => 'datetime',
            'health_certificate_reviewed_at' => 'datetime',
            'health_certificate_update_requested_at' => 'datetime',
            'joined_at' => 'datetime',
            'activated_at' => 'datetime',
            'rejected_at' => 'datetime',
            'injured_until' => 'date',
            'status' => PlayerStatus::class,
            'registered_via' => RegistrationSource::class,
            'suspension_source' => SuspensionSource::class,
        ];
    }

    public function isInjured(?CarbonInterface $onDate = null): bool
    {
        if ($this->injured_until === null) {
            return false;
        }

        $date = $onDate ?? now();

        return $this->injured_until->toDateString() >= $date->toDateString();
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<User, $this> */
    public function healthCertificateReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'health_certificate_reviewed_by');
    }

    /** @return HasMany<KitDelivery, $this> */
    public function kitDeliveries(): HasMany
    {
        return $this->hasMany(KitDelivery::class);
    }

    /** @return HasMany<PlayerTransfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(PlayerTransfer::class);
    }

    protected static function newFactory(): PlayerFactory
    {
        return PlayerFactory::new();
    }
}
