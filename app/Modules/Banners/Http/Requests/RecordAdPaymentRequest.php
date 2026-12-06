<?php

declare(strict_types=1);

namespace App\Modules\Banners\Http\Requests;

use App\Modules\Billing\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecordAdPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::in([PaymentMethod::Cash->value, PaymentMethod::BankTransfer->value])],
        ];
    }
}
