<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Requests;

use App\Modules\Content\DTOs\NewsData;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class SaveNewsRequest extends FormRequest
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
            'body_ar' => ['required', 'string', 'max:5000'],
            'title_en' => ['nullable', 'string', 'max:150', 'required_with:body_en'],
            'body_en' => ['nullable', 'string', 'max:5000', 'required_with:title_en'],
            'category' => ['required', Rule::enum(NewsCategory::class)],
            'status' => ['required', Rule::enum(NewsStatus::class)],
            'published_at' => ['nullable', 'date', 'required_if:status,'.NewsStatus::Scheduled->value],
            'notify_on_publish' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): NewsData
    {
        $titleEn = $this->string('title_en')->trim()->toString();
        $bodyEn = $this->string('body_en')->trim()->toString();
        $publishedAt = $this->filled('published_at')
            ? Carbon::parse($this->string('published_at')->toString())
            : null;

        return new NewsData(
            titleAr: $this->string('title_ar')->trim()->toString(),
            titleEn: $titleEn !== '' ? $titleEn : null,
            bodyAr: $this->string('body_ar')->trim()->toString(),
            bodyEn: $bodyEn !== '' ? $bodyEn : null,
            category: NewsCategory::from($this->string('category')->toString()),
            status: NewsStatus::from($this->string('status')->toString()),
            publishedAt: $publishedAt,
            notifyOnPublish: $this->boolean('notify_on_publish'),
            image: $this->file('image'),
            removeImage: $this->boolean('remove_image'),
        );
    }
}
