<?php

declare(strict_types=1);

namespace App\Modules\Billing\Database\Factories;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Models\PaymentAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentAccount> */
final class PaymentAccountFactory extends Factory
{
    protected $model = PaymentAccount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => null,
            'type' => PaymentAccountType::Wallet,
            'provider_label' => 'Vodafone Cash',
            'account_name' => 'Eagles Academy',
            'account_identifier' => '010'.fake()->numerify('########'),
            'extra' => null,
            'instructions_ar' => null,
            'instructions_en' => null,
            'qr_image_path' => null,
            'is_active' => true,
            'show_in_app' => true,
            'sort_order' => 0,
            'created_by' => User::factory(),
        ];
    }
}
