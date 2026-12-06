<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Services\BillingRulesProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FreezeSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(BillingRulesProvider $rulesProvider): array
    {
        $max = $rulesProvider->get()->freezeMaxDays;

        return [
            'reason' => ['required', Rule::enum(FreezeReason::class)],
            'days' => ['required', 'integer', 'min:1', "max:{$max}"],
        ];
    }
}
