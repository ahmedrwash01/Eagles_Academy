<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->decimal('discount_amount', 12, 2)->default(0)->after('amount');
            $table->string('frozen_from_status')->nullable()->after('status');
            $table->timestamp('reminded_before_at')->nullable()->after('last_reminded_at');
            $table->timestamp('reminded_due_at')->nullable()->after('reminded_before_at');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('plan_id')->nullable()->after('player_id')->constrained('subscription_plans')->nullOnDelete();
            $table->string('reference')->nullable()->after('source');
            $table->timestamp('expires_at')->nullable()->after('paid_at');
            $table->index(['status', 'expires_at']);
        });

        Schema::create('subscription_freezes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->string('reason');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['player_id', 'starts_on']);
            $table->index(['ended_at', 'ends_on']);
        });

        Schema::create('offer_price_changes', function (Blueprint $table): void {
            $table->id();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->decimal('old_price', 12, 2);
            $table->decimal('new_price', 12, 2);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_price_changes');
        Schema::dropIfExists('subscription_freezes');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['reference', 'expires_at']);
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['discount_amount', 'frozen_from_status', 'reminded_before_at', 'reminded_due_at']);
        });
    }
};
