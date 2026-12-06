<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixture_lineup_players', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fixture_id')->constrained('fixtures')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->unsignedTinyInteger('slot_index')->nullable();
            $table->unsignedTinyInteger('bench_order')->nullable();
            $table->timestamps();

            $table->unique(['fixture_id', 'player_id']);
            $table->unique(['fixture_id', 'slot_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_lineup_players');
    }
};
