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
        Schema::table('coaches', function (Blueprint $table): void {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->cascadeOnDelete();
            $table->softDeletes();
            $table->index(['branch_id', 'phone']);
        });

        $firstBranchId = DB::table('branches')->orderBy('id')->value('id');
        if ($firstBranchId !== null) {
            DB::table('coaches')->whereNull('branch_id')->update(['branch_id' => $firstBranchId]);
        }
    }

    public function down(): void
    {
        Schema::table('coaches', function (Blueprint $table): void {
            $table->dropIndex(['branch_id', 'phone']);
            $table->dropConstrainedForeignId('branch_id');
            $table->dropSoftDeletes();
        });
    }
};
