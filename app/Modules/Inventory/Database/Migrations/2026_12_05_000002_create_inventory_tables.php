<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('category');
            $table->decimal('price', 12, 2);
            $table->boolean('has_sizes')->default(false);
            $table->string('kit_item')->nullable();
            $table->unsignedTinyInteger('low_stock_threshold')->default(3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['branch_id', 'kit_item']);
            $table->index(['branch_id', 'category', 'is_active']);
        });

        Schema::create('inventory_stock_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('inventory_products')->cascadeOnDelete();
            $table->unsignedTinyInteger('size')->nullable();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'size']);
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('inventory_products')->cascadeOnDelete();
            $table->unsignedTinyInteger('size')->nullable();
            $table->integer('quantity');
            $table->string('reason');
            $table->nullableMorphs('reference');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_stock_levels');
        Schema::dropIfExists('inventory_products');
    }
};
