<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpdateOfferPricesRequest extends FormRequest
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
            'plans' => ['required', 'array'],
            'plans.*.price' => ['required', 'numeric', 'min:1'],
            'packages' => ['required', 'array'],
            'packages.*.price' => ['required', 'numeric', 'min:1'],
            'academy_active' => ['nullable', 'boolean'],
            'in_pitch_active' => ['nullable', 'boolean'],
            'outside_active' => ['nullable', 'boolean'],
            'features_ar' => ['required', 'string', 'max:500'],
            'features_en' => ['required', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $plans = $this->input('plans', []);
                $dbPlans = SubscriptionPlan::query()->get()->keyBy('id');
                $monthly = null;
                $quarterly = null;

                foreach ($dbPlans as $plan) {
                    $submitted = isset($plans[$plan->id]['price']) ? (float) $plans[$plan->id]['price'] : null;
                    if ($submitted === null) {
                        continue;
                    }
                    if ($plan->duration_months === 1) {
                        $monthly = $submitted;
                    } elseif ($plan->duration_months === 3) {
                        $quarterly = $submitted;
                    }
                }

                if ($monthly !== null && $quarterly !== null && $quarterly >= ($monthly * 3)) {
                    $validator->errors()->add('plans', __('billing::messages.errors.quarterly_not_discounted'));
                }
            },
        ];
    }
}
