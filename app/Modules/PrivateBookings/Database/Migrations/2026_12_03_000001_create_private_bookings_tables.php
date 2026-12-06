<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('private_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('location', 20);
            $table->unsignedTinyInteger('sessions_count');
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['location', 'sessions_count']);
        });

        Schema::create('private_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('private_packages');
            $table->string('focus', 20);
            $table->string('source', 20);
            $table->string('status', 20);
            $table->string('location', 20);
            $table->unsignedTinyInteger('sessions_total');
            $table->decimal('amount', 12, 2);
            $table->unsignedSmallInteger('session_minutes');
            $table->foreignId('preferred_coach_id')->nullable()->constrained('coaches')->nullOnDelete();
            $table->json('preferred_days');
            $table->time('preferred_after_time')->nullable();
            $table->text('preferred_notes')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('coach_id')->nullable()->constrained('coaches')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('private_bookings');
        Schema::dropIfExists('private_packages');
    }
};
