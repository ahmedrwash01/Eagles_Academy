<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kit_deliveries', function (Blueprint $table): void {
            $table->date('available_from')->nullable()->after('delivered_at');
        });
    }

    public function down(): void
    {
        Schema::table('kit_deliveries', function (Blueprint $table): void {
            $table->dropColumn('available_from');
        });
    }
};
