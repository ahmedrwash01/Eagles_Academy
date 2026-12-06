<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Models;

use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Database\Factories\CoachFactory;
use App\Modules\Shared\Support\Locale;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $branch_id
 * @property int|null $user_id
 * @property string $name
 * @property string $phone
 * @property string $title_ar
 * @property string $title_en
 * @property-read string $title
 * @property bool $is_on_leave
 * @property bool $trains_goalkeepers
 */
final class Coach extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<CoachFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'user_id',
        'name',
        'phone',
        'title_ar',
        'title_en',
        'is_on_leave',
        'trains_goalkeepers',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_on_leave' => 'boolean',
            'trains_goalkeepers' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Team, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /**
     * @return HasMany<TrainingSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function title(): Attribute
    {
        return Attribute::get(function (): string {
            $primary = Locale::isRtl() ? $this->title_ar : $this->title_en;
            $fallback = Locale::isRtl() ? $this->title_en : $this->title_ar;

            return (string) ($primary ?: $fallback ?: '');
        });
    }

    protected static function newFactory(): CoachFactory
    {
        return CoachFactory::new();
    }
}
