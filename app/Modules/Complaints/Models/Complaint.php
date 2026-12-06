<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Complaints\Database\Factories\ComplaintFactory;
use App\Modules\Complaints\Enums\ComplaintSource;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int|null $guardian_id
 * @property int|null $player_id
 * @property string $reference
 * @property ComplaintType $type
 * @property int|null $category_id
 * @property string $subject
 * @property string $body
 * @property ComplaintStatus $status
 * @property ComplaintSource $source
 * @property int|null $replied_by
 * @property Carbon|null $replied_at
 * @property Carbon|null $created_at
 * @property-read Guardian|null $guardian
 * @property-read Player|null $player
 * @property-read ComplaintCategory|null $category
 */
final class Complaint extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<ComplaintFactory> */
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'guardian_id',
        'player_id',
        'reference',
        'type',
        'category_id',
        'subject',
        'body',
        'status',
        'source',
        'replied_by',
        'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ComplaintType::class,
            'status' => ComplaintStatus::class,
            'source' => ComplaintSource::class,
            'replied_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ComplaintFactory
    {
        return ComplaintFactory::new();
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<ComplaintCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /** @return HasMany<ComplaintReply, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(ComplaintReply::class, 'complaint_id')->oldest('id');
    }
}
