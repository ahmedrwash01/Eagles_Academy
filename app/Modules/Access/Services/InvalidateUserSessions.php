<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class InvalidateUserSessions
{
    public function handle(int $userId): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $userId)->delete();
        }
    }
}
