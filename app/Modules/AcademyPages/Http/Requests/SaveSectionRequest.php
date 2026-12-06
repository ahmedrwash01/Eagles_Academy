<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Http\Requests;

use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(SectionRegistry $registry): array
    {
        /** @var AcademySection $section */
        $section = $this->route('section');
        $def = $registry->find($section->key);
        $isArticle = $def?->type() === 'article';
        $willBeVisible = $this->boolean('is_visible', $section->is_visible);

        return [
            'title_ar' => [$willBeVisible ? 'required' : 'nullable', 'string', 'max:150'],
            'title_en' => ['nullable', 'string', 'max:150', $isArticle ? 'required_with:body_en' : 'nullable'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'body_ar' => [($isArticle && $willBeVisible) ? 'required' : 'nullable', 'string', 'max:10000'],
            'body_en' => ['nullable', 'string', 'max:10000', $isArticle ? 'required_with:title_en' : 'nullable'],
            'cta_kind' => ['nullable', Rule::in(['none', 'whatsapp', 'phone', 'url'])],
            'cta_value' => ['nullable', 'string', 'max:255'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }
}
