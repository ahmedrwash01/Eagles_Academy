<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Players\Enums\KitItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(ProductCategory::class)],
            'price' => ['required', 'numeric', 'min:1'],
            'has_sizes' => ['nullable', 'boolean'],
            'kit_item' => ['nullable', Rule::enum(KitItem::class)],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'flat_quantity' => ['nullable', 'integer', 'min:0'],
            'quantities' => ['nullable', 'array'],
            'quantities.*' => ['integer', 'min:0'],
        ];
    }
}
