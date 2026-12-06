<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table): void {
            $table->boolean('can_login')->default(false)->after('status');
            $table->string('player_phone', 20)->nullable()->unique()->after('can_login');
            $table->string('player_password')->nullable()->after('player_phone');
            $table->boolean('player_must_change_password')->default(false)->after('player_password');
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table): void {
            $table->dropUnique(['player_phone']);
            $table->dropColumn([
                'can_login',
                'player_phone',
                'player_password',
                'player_must_change_password',
            ]);
        });
    }
};
