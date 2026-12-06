<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Http\Requests;

use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveItemRequest extends FormRequest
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
        $schema = $registry->find($section->key)?->itemSchema();
        $rules = [];

        if ($schema !== null) {
            foreach ($schema->fields as $field) {
                $this->appendFieldRules($rules, $field, $section->key);
            }
            if ($schema->hasImage) {
                $rules['image'] = [
                    ($schema->imageRequired && $this->route('item') === null) ? 'required' : 'nullable',
                    'file', 'mimes:jpg,jpeg,png,webp', 'max:3072',
                ];
                $rules['remove_image'] = ['sometimes', 'boolean'];
            }
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function payload(SectionRegistry $registry): array
    {
        /** @var AcademySection $section */
        $section = $this->route('section');
        $schema = $registry->find($section->key)?->itemSchema();
        $out = ['title_ar' => null, 'title_en' => null, 'subtitle_ar' => null, 'subtitle_en' => null, 'data' => []];

        if ($schema === null) {
            return $out;
        }

        foreach ($schema->fields as $field) {
            if (in_array($field->name, ['title', 'subtitle'], true)) {
                $out[$field->name.'_ar'] = $this->optString($field->name.'_ar');
                $out[$field->name.'_en'] = $this->optString($field->name.'_en');
            } elseif ($field->translatable) {
                $out['data'][$field->name.'_ar'] = $this->optString('data.'.$field->name.'_ar');
                $out['data'][$field->name.'_en'] = $this->optString('data.'.$field->name.'_en');
            } else {
                $out['data'][$field->name] = $this->input('data.'.$field->name);
            }
        }

        return $out;
    }

    /** @param array<string, mixed> $rules */
    private function appendFieldRules(array &$rules, FieldDefinition $field, string $sectionKey): void
    {
        if (in_array($field->name, ['title', 'subtitle'], true)) {
            $rules[$field->name.'_ar'] = [$field->required ? 'required' : 'nullable', 'string', ...$field->rules];
            $rules[$field->name.'_en'] = ['nullable', 'string', ...$field->rules];

            return;
        }

        if ($field->translatable) {
            $rules['data.'.$field->name.'_ar'] = [$field->required ? 'required' : 'nullable', 'string', ...$field->rules];
            $rules['data.'.$field->name.'_en'] = ['nullable', 'string', "required_with:data.{$field->name}_en", ...$field->rules];

            return;
        }

        $extra = $field->rules;
        if ($field->type === 'select' && $field->options !== []) {
            $extra[] = Rule::in(array_keys($field->options));
        }
        if ($sectionKey === 'contact_numbers' && $field->name === 'value') {
            $kind = $this->input('data.kind');
            if ($kind === 'email') {
                $extra[] = 'email';
            } elseif ($kind === 'map_link') {
                $extra[] = 'url';
            } elseif (in_array($kind, ['phone', 'whatsapp'], true)) {
                $extra[] = 'regex:/^[0-9+\-\s()]{6,20}$/';
            }
        }

        $rules['data.'.$field->name] = [$field->required ? 'required' : 'nullable', ...$extra];
    }

    private function optString(string $key): ?string
    {
        $val = trim((string) $this->input($key, ''));

        return $val !== '' ? $val : null;
    }
}
