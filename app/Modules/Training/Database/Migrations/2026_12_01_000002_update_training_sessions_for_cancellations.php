<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->timestamp('cancelled_at')->nullable()->after('ends_at');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
        });

        $friendlyRows = DB::table('training_sessions')->where('type', 'friendly')->get();
        $now = now();

        foreach ($friendlyRows as $row) {
            if ($row->team_id === null) {
                continue;
            }

            $start = Carbon::parse((string) $row->starts_at);
            $end = Carbon::parse((string) $row->ends_at);
            $duration = max(15, (int) $start->diffInMinutes($end));

            DB::table('fixtures')->insert([
                'branch_id' => $row->branch_id,
                'team_id' => $row->team_id,
                'opponent' => 'Friendly Match',
                'competition_id' => null,
                'kickoff_at' => $row->starts_at,
                'duration_minutes' => $duration,
                'pitch_id' => $row->pitch_id,
                'lineup_status' => 'none',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('training_sessions')->where('type', 'friendly')->delete();
    }

    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn('cancelled_at');
        });
    }
};
