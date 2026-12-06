<?php

declare(strict_types=1);

namespace App\Modules\Access\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

final class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('academy.seed_owner_password');

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException('SEED_OWNER_PASSWORD must be set before running OwnerSeeder.');
        }

        $branchId = Branch::query()->where('is_active', true)->orderBy('id')->value('id');

        User::query()->updateOrCreate(
            ['username' => 'academy.eagles'],
            [
                'branch_id' => $branchId,
                'name' => 'خالد عبد الرحمن',
                'password' => $password,
                'job_title' => 'Academy Manager',
                'is_owner' => true,
                'is_active' => true,
            ],
        );
    }
}
