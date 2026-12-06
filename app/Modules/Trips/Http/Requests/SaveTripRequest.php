<?php

declare(strict_types=1);

namespace App\Modules\Trips\Http\Requests;

use App\Modules\Trips\DTOs\TripData;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class SaveTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Trip|null $trip */
        $trip = $this->route('trip');
        $minSeats = $trip !== null ? max(1, $trip->activeRegistrations()->count()) : 1;

        return [
            'title_ar' => ['required', 'string', 'max:150'],
            'description_ar' => ['required', 'string', 'max:5000'],
            'program_ar' => ['required', 'string', 'max:5000'],
            'includes_ar' => ['required', 'string', 'max:5000'],
            'title_en' => ['nullable', 'string', 'max:150', 'required_with:description_en,program_en,includes_en'],
            'description_en' => ['nullable', 'string', 'max:5000', 'required_with:title_en,program_en,includes_en'],
            'program_en' => ['nullable', 'string', 'max:5000', 'required_with:title_en,description_en,includes_en'],
            'includes_en' => ['nullable', 'string', 'max:5000', 'required_with:title_en,description_en,program_en'],
            'destination' => ['required', 'string', 'max:150'],
            'meeting_point' => ['nullable', 'string', 'max:150'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'price' => ['required', 'numeric', 'min:0'],
            'seats_total' => ['required', 'integer', "min:{$minSeats}", 'max:65000'],
            'registration_opens_at' => ['nullable', 'date', 'before:starts_on'],
            'payment_due_on' => ['nullable', 'date', 'before_or_equal:starts_on'],
            'status' => ['required', Rule::in([TripStatus::Draft->value, TripStatus::Published->value])],
            'notify_on_publish' => ['sometimes', 'boolean'],
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): TripData
    {
        $opt = fn (string $k): ?string => ($v = $this->string($k)->trim()->toString()) !== '' ? $v : null;

        return new TripData(
            titleAr: $this->string('title_ar')->trim()->toString(),
            titleEn: $opt('title_en'),
            descriptionAr: $this->string('description_ar')->trim()->toString(),
            descriptionEn: $opt('description_en'),
            programAr: $this->string('program_ar')->trim()->toString(),
            programEn: $opt('program_en'),
            includesAr: $this->string('includes_ar')->trim()->toString(),
            includesEn: $opt('includes_en'),
            destination: $this->string('destination')->trim()->toString(),
            meetingPoint: $opt('meeting_point'),
            startsOn: Carbon::parse($this->string('starts_on')->toString()),
            endsOn: $this->filled('ends_on') ? Carbon::parse($this->string('ends_on')->toString()) : null,
            price: number_format((float) $this->input('price'), 2, '.', ''),
            seatsTotal: $this->integer('seats_total'),
            registrationOpensAt: $this->filled('registration_opens_at') ? Carbon::parse($this->string('registration_opens_at')->toString()) : null,
            paymentDueOn: $this->filled('payment_due_on') ? Carbon::parse($this->string('payment_due_on')->toString()) : null,
            status: TripStatus::from($this->string('status')->toString()),
            notifyOnPublish: $this->boolean('notify_on_publish'),
            coverImage: $this->file('cover_image'),
            removeCover: $this->boolean('remove_cover'),
        );
    }
}
