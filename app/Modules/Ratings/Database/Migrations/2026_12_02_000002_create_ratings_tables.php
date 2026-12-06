<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rating_criteria', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en');
            $table->unsignedTinyInteger('min_score')->default(1);
            $table->unsignedTinyInteger('max_score')->default(10);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->foreignId('coach_id')->nullable()->constrained('coaches')->nullOnDelete();
            $table->date('period');
            $table->decimal('average', 3, 1);
            $table->text('note')->nullable();
            $table->string('recorded_via', 20);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['player_id', 'period']);
            $table->index(['branch_id', 'period']);
        });

        Schema::create('rating_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('rating_criteria');
            $table->unsignedTinyInteger('score');

            $table->unique(['rating_id', 'criterion_id']);
        });

        Schema::create('rating_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coach_id')->constrained('coaches')->cascadeOnDelete();
            $table->date('period');
            $table->timestamp('last_reminded_at');

            $table->unique(['coach_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rating_reminders');
        Schema::dropIfExists('rating_scores');
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('rating_criteria');
    }
};
