<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->string('receipt_path')->nullable()->after('paid_from');
            $table->foreignId('updated_by')->nullable()->after('recorded_by')->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();

            $table->index(['branch_id', 'spent_on']);
        });

        Schema::table('expense_categories', function (Blueprint $table): void {
            $table->index('archived_at');
        });

        Schema::create('cashbox_counts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->decimal('counted_amount', 12, 2);
            $table->decimal('expected_balance', 12, 2);
            $table->decimal('difference', 12, 2);
            $table->string('note', 500)->nullable();
            $table->foreignId('counted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('counted_at');
            $table->timestamps();

            $table->index(['branch_id', 'counted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashbox_counts');

        Schema::table('expense_categories', function (Blueprint $table): void {
            $table->dropIndex(['archived_at']);
        });

        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropIndex(['branch_id', 'spent_on']);
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropSoftDeletes();
            $table->dropColumn('receipt_path');
        });
    }
};
