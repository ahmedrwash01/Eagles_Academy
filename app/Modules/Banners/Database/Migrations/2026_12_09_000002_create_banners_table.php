<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->string('image_path');
            $table->string('title_ar', 150);
            $table->string('title_en', 150)->nullable();
            $table->string('subtitle_ar', 255);
            $table->string('subtitle_en', 255)->nullable();
            $table->string('target_type', 30)->default('none');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_value', 255)->nullable();
            $table->string('audience', 30)->default('all');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('advertiser', 150)->nullable();
            $table->decimal('ad_value', 12, 2)->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('clicks_count')->default(0);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
