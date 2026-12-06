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
        Schema::create('formations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 30)->unique();
            $table->json('line_counts');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('formations')->insert([
            ['name' => '4-3-3', 'line_counts' => json_encode([1, 4, 3, 3]), 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => '4-4-2', 'line_counts' => json_encode([1, 4, 4, 2]), 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => '3-5-2', 'line_counts' => json_encode([1, 3, 5, 2]), 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => '4-2-3-1', 'line_counts' => json_encode([1, 4, 2, 3, 1]), 'is_active' => true, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('formations');
    }
};
