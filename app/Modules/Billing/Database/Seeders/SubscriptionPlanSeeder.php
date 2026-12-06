<?php

declare(strict_types=1);

namespace App\Modules\Billing\Database\Seeders;

use App\Modules\Billing\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

final class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        SubscriptionPlan::query()->updateOrCreate(
            ['code' => 'monthly'],
            [
                'name_ar' => 'اشتراك شهري',
                'name_en' => 'Monthly Subscription',
                'duration_months' => 1,
                'price' => '850.00',
                'is_active' => true,
            ],
        );

        SubscriptionPlan::query()->updateOrCreate(
            ['code' => 'quarterly'],
            [
                'name_ar' => 'اشتراك ربع سنوي',
                'name_en' => 'Quarterly Subscription',
                'duration_months' => 3,
                'price' => '2400.00',
                'is_active' => true,
            ],
        );
    }
}
