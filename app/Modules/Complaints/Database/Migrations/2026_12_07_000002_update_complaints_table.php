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
        Schema::create('complaint_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('complaint_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('complaint_counters', function (Blueprint $table): void {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::table('complaints', function (Blueprint $table): void {
            $table->string('type', 20)->default('complaint')->after('reference');
            $table->foreignId('category_id')->nullable()->after('type')->constrained('complaint_categories')->nullOnDelete();
            $table->string('source', 20)->default('app')->after('status');
            $table->foreignId('player_id')->nullable()->after('guardian_id')->constrained('players')->nullOnDelete();
        });

        $this->backfillCategories();

        Schema::table('complaints', function (Blueprint $table): void {
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table): void {
            $table->string('category')->default('other')->after('reference');
            $table->dropConstrainedForeignId('player_id');
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['type', 'source']);
        });

        Schema::dropIfExists('complaint_counters');
        Schema::dropIfExists('complaint_replies');
        Schema::dropIfExists('complaint_categories');
    }

    private function backfillCategories(): void
    {
        $distinct = DB::table('complaints')
            ->select('category')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        $now = now();

        foreach ($distinct as $index => $value) {
            $categoryId = DB::table('complaint_categories')->insertGetId([
                'name_ar' => (string) $value,
                'name_en' => (string) $value,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('complaints')
                ->where('category', $value)
                ->update(['category_id' => $categoryId]);
        }
    }
};
