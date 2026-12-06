<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Requests;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class QuoteRequest extends FormRequest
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
            'player_id' => ['nullable', 'integer', 'exists:players,id'],
            'lines' => ['nullable', 'array'],
            'lines.*.kind' => ['required', Rule::enum(SaleKind::class)],
            'lines.*.item_id' => ['required', 'integer', 'min:1'],
            'lines.*.size' => ['nullable', 'integer', 'min:1'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'discount_type' => ['nullable', Rule::enum(DiscountType::class)],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
