<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->unsignedBigInteger('pitch_id')->nullable()->change();
            $table->foreignId('private_booking_id')->nullable()->after('player_id')->constrained('private_bookings')->nullOnDelete();
            $table->unsignedTinyInteger('sequence')->nullable()->after('private_booking_id');
        });
    }

    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('private_booking_id');
            $table->dropColumn('sequence');
        });
    }
};
