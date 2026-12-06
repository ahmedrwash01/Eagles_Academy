<?php

declare(strict_types=1);

namespace App\Modules\Forum\Http\Requests;

use App\Modules\Forum\DTOs\ForumEventData;
use App\Modules\Forum\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class SaveForumEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title_ar' => ['required', 'string', 'max:150'],
            'description_ar' => ['required', 'string', 'max:5000'],
            'location_ar' => ['required', 'string', 'max:150'],
            'title_en' => ['nullable', 'string', 'max:150', 'required_with:description_en,location_en'],
            'description_en' => ['nullable', 'string', 'max:5000', 'required_with:title_en,location_en'],
            'location_en' => ['nullable', 'string', 'max:150', 'required_with:title_en,description_en'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::in([EventStatus::Draft->value, EventStatus::Published->value])],
            'notify_on_publish' => ['sometimes', 'boolean'],
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): ForumEventData
    {
        $opt = fn (string $k): ?string => ($v = $this->string($k)->trim()->toString()) !== '' ? $v : null;

        return new ForumEventData(
            titleAr: $this->string('title_ar')->trim()->toString(),
            titleEn: $opt('title_en'),
            descriptionAr: $this->string('description_ar')->trim()->toString(),
            descriptionEn: $opt('description_en'),
            locationAr: $this->string('location_ar')->trim()->toString(),
            locationEn: $opt('location_en'),
            startsAt: Carbon::parse($this->string('starts_at')->toString()),
            endsAt: $this->filled('ends_at') ? Carbon::parse($this->string('ends_at')->toString()) : null,
            status: EventStatus::from($this->string('status')->toString()),
            notifyOnPublish: $this->boolean('notify_on_publish'),
            coverImage: $this->file('cover_image'),
            removeCover: $this->boolean('remove_cover'),
        );
    }
}
