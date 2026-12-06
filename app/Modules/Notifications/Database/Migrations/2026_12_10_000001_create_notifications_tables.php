<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('rule_key', 60)->nullable();
            $table->string('type', 30);
            $table->string('title_ar', 150);
            $table->string('title_en', 150)->nullable();
            $table->text('body_ar');
            $table->text('body_en')->nullable();
            $table->string('target_type', 30)->default('none');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_value', 255)->nullable();
            $table->string('audience_type', 40);
            $table->json('audience_ref')->nullable();
            $table->json('audience_label');
            $table->string('status', 20)->default('queued');
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('dedupe_key', 190)->nullable()->unique();
            $table->nullableMorphs('subject');
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
            $table->index(['kind', 'created_at']);
        });

        Schema::create('app_notification_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('notification_id')->constrained('app_notifications')->cascadeOnDelete();
            $table->string('recipient_type', 20);
            $table->unsignedBigInteger('recipient_id');
            $table->string('locale', 2)->default('ar');
            $table->string('push_status', 20)->default('pending');
            $table->string('push_error', 255)->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['notification_id', 'recipient_type', 'recipient_id'], 'app_notif_recip_unique');
            $table->index(['recipient_type', 'recipient_id', 'read_at'], 'app_notif_recip_inbox_idx');
        });

        Schema::create('device_tokens', function (Blueprint $table): void {
            $table->id();
            $table->string('owner_type', 20);
            $table->unsignedBigInteger('owner_id');
            $table->string('token', 255)->unique();
            $table->string('platform', 20);
            $table->string('locale', 2)->default('ar');
            $table->timestamp('last_seen_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['owner_type', 'owner_id']);
        });

        Schema::create('automatic_notification_settings', function (Blueprint $table): void {
            $table->string('key', 60)->primary();
            $table->boolean('is_enabled')->default(true);
            $table->string('title_ar', 150)->nullable();
            $table->string('title_en', 150)->nullable();
            $table->text('body_ar')->nullable();
            $table->text('body_en')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automatic_notification_settings');
        Schema::dropIfExists('device_tokens');
        Schema::dropIfExists('app_notification_recipients');
        Schema::dropIfExists('app_notifications');
    }
};
