<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateBillingRulesRequest extends FormRequest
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
            'subscription_due_mode' => ['required', Rule::in(['fixed_day', 'registration_date'])],
            'subscription_due_day' => ['required', 'integer', 'between:1,28'],
            'grace_days' => ['required', 'integer', 'between:0,30'],
            'auto_suspend_days' => ['required', 'integer', 'gt:grace_days', 'max:180'],
            'sibling_discount_percent' => ['required', 'integer', 'between:0,100'],
            'freeze_max_days' => ['required', 'integer', 'between:1,90'],
            'freezes_per_season' => ['required', 'integer', 'between:0,5'],
            'reminder_days_before' => ['required', 'integer', 'between:0,14'],
            'remind_on_due_day' => ['nullable', 'boolean'],
        ];
    }
}
