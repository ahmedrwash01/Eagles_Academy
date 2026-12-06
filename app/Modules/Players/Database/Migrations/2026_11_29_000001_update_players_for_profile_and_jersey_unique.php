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
            $table->timestamp('health_certificate_uploaded_at')->nullable()->after('health_certificate_expires_on');
            $table->timestamp('health_certificate_reviewed_at')->nullable()->after('health_certificate_uploaded_at');
            $table->foreignId('health_certificate_reviewed_by')
                ->nullable()
                ->after('health_certificate_reviewed_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('health_certificate_update_requested_at')->nullable()->after('health_certificate_reviewed_by');
            $table->string('suspension_reason', 500)->nullable()->after('rejection_reason');

            $table->unique(['team_id', 'jersey_number']);
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table): void {
            $table->dropUnique(['team_id', 'jersey_number']);
            $table->dropConstrainedForeignId('health_certificate_reviewed_by');
            $table->dropColumn([
                'health_certificate_uploaded_at',
                'health_certificate_reviewed_at',
                'health_certificate_update_requested_at',
                'suspension_reason',
            ]);
        });
    }
};
