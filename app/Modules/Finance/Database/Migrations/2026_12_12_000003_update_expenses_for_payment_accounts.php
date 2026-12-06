<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->foreignId('payment_account_id')->nullable()->after('paid_from')->constrained('payment_accounts')->nullOnDelete();
        });

        // Backfill legacy 'bank' and 'wallet' expenses to the first matching payment account;
        // if no matching account exists yet, fall back to 'cashbox' so every expense remains valid.
        $bankAccountId = DB::table('payment_accounts')->where('type', 'bank_transfer')->whereNull('deleted_at')->value('id');
        if ($bankAccountId !== null) {
            DB::table('expenses')->where('paid_from', 'bank')->update([
                'paid_from' => 'account',
                'payment_account_id' => $bankAccountId,
            ]);
        } else {
            DB::table('expenses')->where('paid_from', 'bank')->update(['paid_from' => 'cashbox']);
        }

        $walletAccountId = DB::table('payment_accounts')->where('type', 'wallet')->whereNull('deleted_at')->value('id');
        if ($walletAccountId !== null) {
            DB::table('expenses')->where('paid_from', 'wallet')->update([
                'paid_from' => 'account',
                'payment_account_id' => $walletAccountId,
            ]);
        } else {
            DB::table('expenses')->where('paid_from', 'wallet')->update(['paid_from' => 'cashbox']);
        }
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_account_id');
        });
    }
};
