<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateAppSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'splash_image' => ['nullable', 'image', 'max:2048'],
            'splash_sentence_ar' => ['nullable', 'string', 'max:250'],
            'splash_sentence_en' => ['nullable', 'string', 'max:250'],
            'registration_min_age' => ['required', 'integer', 'between:1,99'],
            'registration_max_age' => ['required', 'integer', 'between:1,99', 'gte:registration_min_age'],
            'kit_sizes' => ['required', 'string', 'max:100'],
            'app_default_locale' => ['required', 'in:ar,en'],
            'min_app_version' => ['required', 'string', 'regex:/^\d+\.\d+\.\d+$/'],
            'maintenance_enabled' => ['nullable', 'boolean'],
            'maintenance_message_ar' => ['nullable', 'string', 'max:500'],
            'maintenance_message_en' => ['nullable', 'string', 'max:500'],
            'about_app_ar' => ['nullable', 'string', 'max:2000'],
            'about_app_en' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
