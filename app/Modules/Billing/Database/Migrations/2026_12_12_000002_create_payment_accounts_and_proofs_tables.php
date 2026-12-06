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
        Schema::create('payment_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('type', 32);
            $table->string('provider_label', 120);
            $table->string('account_name', 150);
            $table->string('account_identifier', 150);
            $table->json('extra')->nullable();
            $table->text('instructions_ar')->nullable();
            $table->text('instructions_en')->nullable();
            $table->string('qr_image_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_app')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active']);
            $table->index(['branch_id', 'is_active', 'show_in_app']);
        });

        Schema::create('payment_proofs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt');
            $table->string('source', 32);
            $table->string('file_path', 255);
            $table->string('file_hash', 64)->index();
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->string('reference_number', 120)->nullable()->index();
            $table->decimal('amount_claimed', 12, 2);
            $table->date('paid_on');
            $table->string('payer_name', 150)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('submitted_by_type', 120)->nullable();
            $table->unsignedBigInteger('submitted_by_id')->nullable();
            $table->timestamp('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('decision', 32)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->boolean('verified_in_account')->default(false);
            $table->string('statement_reference', 120)->nullable();
            $table->foreignId('duplicate_of_proof_id')->nullable()->constrained('payment_proofs')->nullOnDelete();
            $table->string('duplicate_override_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['payment_id', 'attempt']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('payment_account_id')->nullable()->after('pos_invoice_id')->constrained('payment_accounts')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable()->after('paid_at');
            $table->dropColumn('reference');
        });

        DB::table('payments')->where('method', 'fawry')->update(['method' => 'bank_transfer']);
        DB::table('payments')->where('status', 'pending')->where('method', '!=', 'cash')->update(['status' => 'awaiting_proof']);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('reference')->nullable()->after('source');
            $table->dropConstrainedForeignId('payment_account_id');
            $table->dropColumn('submitted_at');
        });

        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('payment_accounts');
    }
};
