<?php

declare(strict_types=1);

namespace App\Modules\Trips\Models;

use App\Modules\Academy\Support\Concerns\BelongsToBranch;
use App\Modules\Access\Models\User;
use App\Modules\Shared\Support\Concerns\HasLocalizedAttributes;
use App\Modules\Trips\Database\Factories\TripFactory;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Enums\TripStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $title_ar
 * @property string|null $title_en
 * @property string $description_ar
 * @property string|null $description_en
 * @property string $program_ar
 * @property string|null $program_en
 * @property string $includes_ar
 * @property string|null $includes_en
 * @property string $destination
 * @property string|null $meeting_point
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property string $price
 * @property int $seats_total
 * @property Carbon|null $registration_opens_at
 * @property Carbon|null $payment_due_on
 * @property string|null $cover_image_path
 * @property TripStatus $status
 * @property bool $notify_on_publish
 * @property Carbon|null $registration_notified_at
 * @property int|null $created_by
 * @property-read string $title
 * @property-read string $description
 * @property-read string $program
 * @property-read string $includes
 */
final class Trip extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<TripFactory> */
    use HasFactory;

    use HasLocalizedAttributes;
    use SoftDeletes;

    protected $fillable = [
        'branch_id', 'title_ar', 'title_en', 'description_ar', 'description_en',
        'program_ar', 'program_en', 'includes_ar', 'includes_en',
        'destination', 'meeting_point', 'starts_on', 'ends_on', 'price',
        'seats_total', 'registration_opens_at', 'payment_due_on', 'cover_image_path',
        'status', 'notify_on_publish', 'registration_notified_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'price' => 'decimal:2',
            'seats_total' => 'integer',
            'registration_opens_at' => 'datetime',
            'payment_due_on' => 'date',
            'status' => TripStatus::class,
            'notify_on_publish' => 'boolean',
            'registration_notified_at' => 'datetime',
        ];
    }

    protected static function newFactory(): TripFactory
    {
        return TripFactory::new();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<TripRegistration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(TripRegistration::class, 'trip_id');
    }

    /** @return HasMany<TripRegistration, $this> */
    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Registered->value);
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('title'));
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('description'));
    }

    protected function program(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('program'));
    }

    protected function includes(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('includes'));
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image_path !== null ? Storage::disk('public')->url($this->cover_image_path) : null;
    }
}
