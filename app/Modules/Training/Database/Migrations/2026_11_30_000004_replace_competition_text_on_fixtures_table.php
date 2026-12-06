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
        Schema::table('fixtures', function (Blueprint $table): void {
            $table->foreignId('competition_id')->nullable()->after('opponent')->constrained('competitions')->nullOnDelete();
        });

        $distinct = DB::table('fixtures')
            ->whereNotNull('competition')
            ->where('competition', '!=', '')
            ->distinct()
            ->pluck('competition');

        $now = now();
        foreach ($distinct as $name) {
            $trimmed = trim((string) $name);
            if ($trimmed === '') {
                continue;
            }

            $existingId = DB::table('competitions')
                ->where('name_ar', $trimmed)
                ->orWhere('name_en', $trimmed)
                ->value('id');

            $competitionId = $existingId ?? DB::table('competitions')->insertGetId([
                'name_ar' => $trimmed,
                'name_en' => $trimmed,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('fixtures')
                ->where('competition', $name)
                ->update(['competition_id' => $competitionId]);
        }

        Schema::table('fixtures', function (Blueprint $table): void {
            $table->dropColumn('competition');
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table): void {
            $table->string('competition')->nullable()->after('opponent');
        });

        $rows = DB::table('fixtures')
            ->join('competitions', 'competitions.id', '=', 'fixtures.competition_id')
            ->select('fixtures.id', 'competitions.name_ar')
            ->get();

        foreach ($rows as $row) {
            DB::table('fixtures')->where('id', $row->id)->update(['competition' => $row->name_ar]);
        }

        Schema::table('fixtures', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('competition_id');
        });
    }
};
