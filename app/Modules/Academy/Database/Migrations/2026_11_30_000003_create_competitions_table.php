<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table): void {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en');
            $table->timestamps();
        });

        Schema::create('competition_team', function (Blueprint $table): void {
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->unique(['team_id', 'competition_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_team');
        Schema::dropIfExists('competitions');
    }
};
