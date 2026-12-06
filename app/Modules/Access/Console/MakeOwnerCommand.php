<?php

declare(strict_types=1);

namespace App\Modules\Access\Console;

use App\Modules\Access\Models\User;
use Illuminate\Console\Command;

final class MakeOwnerCommand extends Command
{
    protected $signature = 'access:make-owner {username}';

    protected $description = 'Promote an existing user to owner';

    public function handle(): int
    {
        $username = strtolower(trim((string) $this->argument('username')));
        $user = User::query()->where('username', $username)->first();

        if ($user === null) {
            $this->error("User '{$username}' not found.");

            return self::FAILURE;
        }

        $user->update(['is_owner' => true]);
        $this->info("User '{$username}' is now an owner.");

        return self::SUCCESS;
    }
}
