<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table): void {
            $table->string('season', 20)->nullable()->after('name_en');
            $table->string('status', 20)->default('active')->after('season');
            $table->boolean('is_published')->default(true)->after('status');
        });

        Schema::table('fixtures', function (Blueprint $table): void {
            $table->unsignedTinyInteger('our_score')->nullable()->after('cancelled_by');
            $table->unsignedTinyInteger('opponent_score')->nullable()->after('our_score');
            $table->timestamp('result_recorded_at')->nullable()->after('opponent_score');
        });

        Schema::create('competition_standings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->string('team_name', 120);
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->unsignedSmallInteger('played')->default(0);
            $table->unsignedSmallInteger('won')->default(0);
            $table->unsignedSmallInteger('drawn')->default(0);
            $table->unsignedSmallInteger('lost')->default(0);
            $table->unsignedSmallInteger('goals_for')->default(0);
            $table->unsignedSmallInteger('goals_against')->default(0);
            $table->unsignedSmallInteger('points')->default(0);
            $table->timestamps();

            $table->unique(['competition_id', 'team_name']);
        });

        Schema::create('competition_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->string('player_name', 120);
            $table->string('from_club', 120);
            $table->string('to_club', 120);
            $table->date('transferred_on');
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_transfers');
        Schema::dropIfExists('competition_standings');

        Schema::table('fixtures', function (Blueprint $table): void {
            $table->dropColumn(['our_score', 'opponent_score', 'result_recorded_at']);
        });

        Schema::table('competitions', function (Blueprint $table): void {
            $table->dropColumn(['season', 'status', 'is_published']);
        });
    }
};
