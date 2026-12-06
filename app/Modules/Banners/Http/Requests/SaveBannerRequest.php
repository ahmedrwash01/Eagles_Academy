<?php

declare(strict_types=1);

namespace App\Modules\Banners\Http\Requests;

use App\Modules\Banners\DTOs\BannerData;
use App\Modules\Banners\Enums\AppScreen;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Services\BannerTargetRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isCreate = $this->route('banner') === null;

        return [
            'title_ar' => ['required', 'string', 'max:150'],
            'subtitle_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:150', 'required_with:subtitle_en'],
            'subtitle_en' => ['nullable', 'string', 'max:255', 'required_with:title_en'],
            'image' => [$isCreate ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'target_type' => ['required', Rule::enum(BannerTarget::class)],
            'target_id' => ['nullable', 'integer'],
            'target_value' => ['nullable', 'string', 'max:255'],
            'audience' => ['required', Rule::enum(BannerAudience::class)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'advertiser' => ['nullable', 'string', 'max:150', 'required_with:ad_value'],
            'ad_value' => ['nullable', 'numeric', 'min:0'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }

    public function after(BannerTargetRegistry $registry): array
    {
        return [
            function (Validator $validator) use ($registry): void {
                $this->validateImageDimensions($validator);
                $this->validateTarget($validator, $registry);
            },
        ];
    }

    public function toDto(): BannerData
    {
        $opt = fn (string $k): ?string => ($v = $this->string($k)->trim()->toString()) !== '' ? $v : null;
        $target = BannerTarget::from($this->string('target_type')->toString());

        return new BannerData(
            titleAr: $this->string('title_ar')->trim()->toString(),
            titleEn: $opt('title_en'),
            subtitleAr: $this->string('subtitle_ar')->trim()->toString(),
            subtitleEn: $opt('subtitle_en'),
            targetType: $target,
            targetId: in_array($target, [BannerTarget::News, BannerTarget::Trip, BannerTarget::Event], true) ? $this->integer('target_id') : null,
            targetValue: in_array($target, [BannerTarget::Link, BannerTarget::AcademySection, BannerTarget::AppScreen], true) ? $opt('target_value') : null,
            audience: BannerAudience::from($this->string('audience')->toString()),
            startsOn: Carbon::parse($this->string('starts_on')->toString()),
            endsOn: Carbon::parse($this->string('ends_on')->toString()),
            advertiser: $opt('advertiser'),
            adValue: $this->filled('ad_value') ? number_format((float) $this->input('ad_value'), 2, '.', '') : null,
            isVisible: $this->boolean('is_visible'),
            image: $this->file('image'),
        );
    }

    private function validateImageDimensions(Validator $validator): void
    {
        $file = $this->file('image');
        if ($file === null || ! $file->isValid()) {
            return;
        }
        $info = @getimagesize($file->getRealPath());
        if ($info === false) {
            return;
        }
        [$width, $height] = $info;
        if ($width < 1000) {
            $validator->errors()->add('image', __('banners::messages.errors.image_min_width'));
        }
        $ratio = $height > 0 ? ($width / $height) : 0;
        if ($ratio < 1.6 || $ratio > 2.4) {
            $validator->errors()->add('image', __('banners::messages.errors.image_ratio'));
        }
    }

    private function validateTarget(Validator $validator, BannerTargetRegistry $registry): void
    {
        $type = BannerTarget::tryFrom($this->string('target_type')->toString());
        if ($type === null || $type === BannerTarget::None) {
            return;
        }
        if ($type === BannerTarget::Link) {
            $url = (string) $this->input('target_value', '');
            if (! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with($url, 'http')) {
                $validator->errors()->add('target_value', __('banners::messages.errors.invalid_url'));
            }

            return;
        }
        if ($type === BannerTarget::AppScreen) {
            if (AppScreen::tryFrom((string) $this->input('target_value', '')) === null) {
                $validator->errors()->add('target_value', __('banners::messages.errors.invalid_target'));
            }

            return;
        }
        $provider = $registry->find($type);
        $targetKey = $type === BannerTarget::AcademySection ? $this->input('target_value') : $this->input('target_id');
        if ($provider === null || $targetKey === null || ! $provider->exists($targetKey)) {
            $validator->errors()->add($type === BannerTarget::AcademySection ? 'target_value' : 'target_id', __('banners::messages.errors.invalid_target'));
        }
    }
}
