<?php

declare(strict_types=1);

use App\Modules\Settings\Enums\SettingKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->whereIn('key', [
            'auto_activate_after_online_payment',
            'payment_method_card',
            'payment_method_wallet',
            'payment_method_instapay',
            'payment_method_fawry',
            'payment_method_cash',
            'payment_accounts_card',
            'payment_accounts_wallet',
            'payment_accounts_instapay',
            'payment_accounts_fawry',
            'payment_wallet_number',
            'payment_instapay_handle',
            'payment_bank_name',
            'payment_bank_account',
        ])->delete();

        $defaults = [
            SettingKey::AcceptCashAtAcademy,
            SettingKey::ProofWindowHours,
            SettingKey::ProofMaxAttempts,
            SettingKey::ProofReviewSlaHours,
            SettingKey::ActivateOnRegistrationApproval,
            SettingKey::ProofRetentionMonths,
        ];

        $now = now();
        foreach ($defaults as $key) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key->value],
                ['value' => $key->defaultValue(), 'updated_at' => $now],
            );
        }
    }

    public function down(): void {}
};
