<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Requests\Concerns;

use App\Modules\Training\DTOs\PitchData;
use App\Modules\Training\Enums\PitchFormat;
use App\Modules\Training\Enums\PitchSurface;
use Illuminate\Validation\Rule;

trait SharesPitchRules
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'surface' => ['required', Rule::enum(PitchSurface::class)],
            'size' => ['required', Rule::enum(PitchFormat::class)],
            'is_owned' => ['required', 'boolean'],
            'hourly_rent' => ['nullable', 'required_if:is_owned,0,false', 'numeric', 'min:1'],
            'has_lighting' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): PitchData
    {
        $isOwned = $this->boolean('is_owned');

        return new PitchData(
            nameAr: trim((string) $this->validated('name_ar')),
            nameEn: trim((string) $this->validated('name_en')),
            surface: PitchSurface::from((string) $this->validated('surface')),
            size: PitchFormat::from((string) $this->validated('size')),
            isOwned: $isOwned,
            hourlyRent: $isOwned ? null : number_format((float) $this->validated('hourly_rent'), 2, '.', ''),
            hasLighting: $this->boolean('has_lighting'),
        );
    }
}
