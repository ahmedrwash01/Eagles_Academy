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
        Schema::table('pitches', function (Blueprint $table): void {
            $table->boolean('has_lighting')->default(false)->after('hourly_rent');
            $table->softDeletes();
        });

        DB::table('pitches')->where('surface', 'Artificial Turf')->update(['surface' => 'artificial_turf']);
        DB::table('pitches')->where('surface', 'Natural Grass')->update(['surface' => 'natural_grass']);
        DB::table('pitches')->where('surface', 'Indoor')->update(['surface' => 'indoor']);
        DB::table('pitches')->where('size', '5v5')->update(['size' => '5x5']);
        DB::table('pitches')->where('size', '7v7')->update(['size' => '7x7']);
        DB::table('pitches')->where('size', '11v11')->update(['size' => '11x11']);
    }

    public function down(): void
    {
        Schema::table('pitches', function (Blueprint $table): void {
            $table->dropColumn('has_lighting');
            $table->dropSoftDeletes();
        });
    }
};
