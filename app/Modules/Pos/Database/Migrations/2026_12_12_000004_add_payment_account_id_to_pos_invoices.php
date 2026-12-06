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
        Schema::table('pos_invoices', function (Blueprint $table): void {
            $table->foreignId('payment_account_id')->nullable()->after('payment_method')->constrained('payment_accounts')->nullOnDelete();
        });

        DB::table('pos_invoices')->where('payment_method', 'fawry')->update(['payment_method' => 'bank_transfer']);
    }

    public function down(): void
    {
        Schema::table('pos_invoices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_account_id');
        });
    }
};
