<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use App\Modules\Notifications\Services\AutomaticNotificationRegistry;
use App\Modules\Notifications\Services\TemplateRenderer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpdateRuleTemplateRequest extends FormRequest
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
            'title_en' => ['nullable', 'string', 'max:150', 'required_with:body_en'],
            'body_ar' => ['required', 'string', 'max:1000'],
            'body_en' => ['nullable', 'string', 'max:1000', 'required_with:title_en'],
        ];
    }

    public function after(AutomaticNotificationRegistry $registry, TemplateRenderer $renderer): array
    {
        return [
            function (Validator $validator) use ($registry, $renderer): void {
                $rule = $registry->find((string) $this->route('key'));
                if ($rule === null) {
                    return;
                }
                $allowed = $rule->placeholders();
                foreach (['title_ar', 'title_en', 'body_ar', 'body_en'] as $field) {
                    $val = (string) $this->input($field, '');
                    if ($val === '') {
                        continue;
                    }
                    $unknown = $renderer->unknownPlaceholders($val, $allowed);
                    if ($unknown !== []) {
                        $validator->errors()->add($field, __('notifications::messages.errors.unknown_placeholders', [
                            'placeholders' => implode(', ', $unknown),
                        ]));
                    }
                }
            },
        ];
    }
}
