<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('title_ar', 150);
            $table->string('title_en', 150)->nullable();
            $table->text('description_ar');
            $table->text('description_en')->nullable();
            $table->text('program_ar');
            $table->text('program_en')->nullable();
            $table->text('includes_ar');
            $table->text('includes_en')->nullable();
            $table->string('destination', 150);
            $table->string('meeting_point', 150)->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('price', 12, 2);
            $table->unsignedSmallInteger('seats_total');
            $table->dateTime('registration_opens_at')->nullable();
            $table->date('payment_due_on')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('notify_on_publish')->default(false);
            $table->timestamp('registration_notified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('trip_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('source', 20)->default('manual');
            $table->string('status', 20)->default('registered')->index();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamp('registered_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['trip_id', 'player_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_registrations');
        Schema::dropIfExists('trips');
    }
};
