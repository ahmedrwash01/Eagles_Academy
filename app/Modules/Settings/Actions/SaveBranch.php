<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Academy\Models\Branch;
use App\Modules\Settings\Events\SettingsUpdated;

final class SaveBranch
{
    /** @param array{name_ar: string, name_en: string, phone?: string|null, sort_order?: int|null} $attributes */
    public function handle(array $attributes, ?Branch $branch = null): Branch
    {
        $data = [
            'name_ar' => $attributes['name_ar'],
            'name_en' => $attributes['name_en'],
            'phone' => $attributes['phone'] ?? null,
            'sort_order' => (int) ($attributes['sort_order'] ?? 0),
        ];

        if ($branch !== null) {
            $branch->update($data);
        } else {
            $branch = Branch::query()->create([...$data, 'is_active' => true]);
        }

        SettingsUpdated::dispatch(['branches']);

        return $branch;
    }
}
