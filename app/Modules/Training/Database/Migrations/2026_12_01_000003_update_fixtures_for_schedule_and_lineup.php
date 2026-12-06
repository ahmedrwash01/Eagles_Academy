<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table): void {
            $table->string('opponent')->nullable()->change();
            $table->unsignedSmallInteger('duration_minutes')->default(90)->after('kickoff_at');
            $table->foreignId('opponent_team_id')->nullable()->after('opponent')->constrained('teams')->nullOnDelete();
            $table->string('venue_note')->nullable()->after('pitch_id');
            $table->string('formation', 20)->default('4-3-3')->after('lineup_status');
            $table->unsignedInteger('lineup_version')->default(0)->after('formation');
            $table->string('lineup_updated_via', 20)->nullable()->after('lineup_updated_by');
            $table->timestamp('cancelled_at')->nullable()->after('lineup_updated_via');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropConstrainedForeignId('opponent_team_id');
            $table->dropColumn([
                'duration_minutes',
                'venue_note',
                'formation',
                'lineup_version',
                'lineup_updated_via',
                'cancelled_at',
            ]);
        });
    }
};
