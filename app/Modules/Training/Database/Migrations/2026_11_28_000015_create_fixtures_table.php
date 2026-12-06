<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixtures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('opponent');
            $table->string('competition')->nullable();
            $table->dateTime('kickoff_at')->index();
            $table->foreignId('pitch_id')->nullable()->constrained('pitches')->nullOnDelete();
            $table->string('lineup_status')->default('none');
            $table->timestamp('lineup_updated_at')->nullable();
            $table->foreignId('lineup_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixtures');
    }
};
