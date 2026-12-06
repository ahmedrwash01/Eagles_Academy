<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kit_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->string('item');
            $table->timestamp('delivered_at')->nullable();
            $table->unique(['player_id', 'item']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kit_deliveries');
    }
};
