<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Modules\Attendance\Database\Factories\AttendanceReminderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $attendable_type
 * @property int $attendable_id
 * @property Carbon $reminded_at
 */
final class AttendanceReminder extends Model
{
    /** @use HasFactory<AttendanceReminderFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'attendable_type',
        'attendable_id',
        'reminded_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'reminded_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function attendable(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function newFactory(): AttendanceReminderFactory
    {
        return AttendanceReminderFactory::new();
    }
}
