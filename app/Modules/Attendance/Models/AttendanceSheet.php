<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Attendance\Database\Factories\AttendanceSheetFactory;
use App\Modules\Shared\Enums\RecordedVia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $attendable_type
 * @property int $attendable_id
 * @property int $recorded_by
 * @property RecordedVia $recorded_via
 * @property Carbon $recorded_at
 * @property int|null $edited_by
 * @property Carbon|null $edited_at
 * @property int $version
 */
final class AttendanceSheet extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<AttendanceSheetFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id',
        'attendable_type',
        'attendable_id',
        'recorded_by',
        'recorded_via',
        'recorded_at',
        'edited_by',
        'edited_at',
        'version',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'recorded_via' => RecordedVia::class,
            'recorded_at' => 'datetime',
            'edited_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function attendable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'sheet_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    protected static function newFactory(): AttendanceSheetFactory
    {
        return AttendanceSheetFactory::new();
    }
}
