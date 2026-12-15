<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateCoachAccount
{
    public function execute(Coach $coach, string $username, ?string $password = null): string
    {
        return DB::transaction(function () use ($coach, $username, $password): string {
            $hasCustomPassword = $password !== null && trim($password) !== '';
            $plainPassword = $hasCustomPassword ? $password : Str::random(10);

            $user = User::query()->create([
                'branch_id' => $coach->branch_id,
                'name' => $coach->name,
                'username' => strtolower(trim($username)),
                'password' => $plainPassword,
                'job_title' => $coach->title_en,
                'is_owner' => false,
                'is_active' => true,
                'must_change_password' => ! $hasCustomPassword,
            ]);

            $coach->update(['user_id' => $user->id]);

            return $plainPassword;
        });
    }
}
