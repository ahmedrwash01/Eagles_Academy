<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sheets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('attendable_type', 40);
            $table->unsignedBigInteger('attendable_id');
            $table->foreignId('recorded_by')->constrained('users');
            $table->string('recorded_via', 20);
            $table->timestamp('recorded_at');
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('edited_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['attendable_type', 'attendable_id']);
            $table->index(['branch_id', 'recorded_at']);
        });

        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sheet_id')->constrained('attendance_sheets')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->string('status', 20);
            $table->timestamps();

            $table->unique(['sheet_id', 'player_id']);
        });

        Schema::create('attendance_reminders', function (Blueprint $table): void {
            $table->id();
            $table->string('attendable_type', 40);
            $table->unsignedBigInteger('attendable_id');
            $table->timestamp('reminded_at');

            $table->unique(['attendable_type', 'attendable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_reminders');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sheets');
    }
};
