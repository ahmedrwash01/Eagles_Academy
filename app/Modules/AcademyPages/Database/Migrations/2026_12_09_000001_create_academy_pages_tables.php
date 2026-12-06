<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_sections', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('title_ar', 150)->nullable();
            $table->string('title_en', 150)->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->text('body_ar')->nullable();
            $table->text('body_en')->nullable();
            $table->string('cta_kind', 20)->default('none');
            $table->string('cta_value', 255)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('academy_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id')->constrained('academy_sections')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('title_ar', 150)->nullable();
            $table->string('title_en', 150)->nullable();
            $table->string('subtitle_ar', 255)->nullable();
            $table->string('subtitle_en', 255)->nullable();
            $table->string('image_path')->nullable();
            $table->json('data')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['section_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_items');
        Schema::dropIfExists('academy_sections');
    }
};
