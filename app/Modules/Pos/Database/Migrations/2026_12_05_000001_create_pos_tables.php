<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('opened_at');
            $table->decimal('opening_balance', 12, 2);
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('counted_cash', 12, 2)->nullable();
            $table->decimal('difference', 12, 2)->nullable();
            $table->string('close_note', 500)->nullable();
            $table->unsignedBigInteger('open_cashier_id')
                ->nullable()
                ->virtualAs('CASE WHEN closed_at IS NULL THEN cashier_id ELSE NULL END');
            $table->timestamps();

            $table->unique('open_cashier_id', 'pos_shifts_open_cashier_unique');
            $table->index(['branch_id', 'opened_at']);
        });

        Schema::create('pos_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('pos_shifts')->restrictOnDelete();
            $table->string('number');
            $table->string('customer_type');
            $table->foreignId('player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('status');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->string('discount_type')->default('none');
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('discount_reason')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->decimal('amount_received', 12, 2)->nullable();
            $table->decimal('change_given', 12, 2)->nullable();
            $table->timestamp('held_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('return_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('return_reason')->nullable();
            $table->foreignId('return_shift_id')->nullable()->constrained('pos_shifts')->nullOnDelete();
            $table->timestamps();

            $table->unique(['branch_id', 'number']);
            $table->index(['shift_id', 'status']);
            $table->index('paid_at');
        });

        Schema::create('pos_invoice_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('pos_invoices')->cascadeOnDelete();
            $table->string('kind');
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedTinyInteger('size')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('gross_total', 12, 2);
            $table->decimal('discount_share', 12, 2)->default(0);
            $table->decimal('net_total', 12, 2);
            $table->string('title_ar');
            $table->string('title_en');
            $table->json('meta')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pos_invoice_counters', function (Blueprint $table): void {
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->char('period', 4);
            $table->unsignedInteger('last_number')->default(0);

            $table->primary(['branch_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_invoice_counters');
        Schema::dropIfExists('pos_invoice_lines');
        Schema::dropIfExists('pos_invoices');
        Schema::dropIfExists('pos_shifts');
    }
};
