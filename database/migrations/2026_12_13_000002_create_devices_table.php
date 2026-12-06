<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $table->string('owner_type', 120);
            $table->unsignedBigInteger('owner_id');
            $table->string('fcm_token', 512)->unique();
            $table->string('platform', 20);
            $table->string('language', 5)->default('ar');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['owner_type', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
