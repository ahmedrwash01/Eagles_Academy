<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Events\UserCreated;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\UserPolicyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateUser
{
    public function __construct(
        private readonly UserPolicyService $policy,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $pages
     * @return array{user: User, plainPassword: string}
     */
    public function handle(User $actor, array $attributes, array $pages): array
    {
        $plain = Str::random(10).'a1';

        $user = DB::transaction(function () use ($actor, $attributes, $pages, $plain): User {
            $user = User::query()->create([
                'name' => $attributes['name'],
                'username' => strtolower(trim((string) $attributes['username'])),
                'password' => $plain,
                'job_title' => $attributes['job_title'] ?? null,
                'phone' => $attributes['phone'] ?? null,
                'branch_id' => $attributes['branch_id'],
                'is_owner' => false,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            foreach (array_unique($pages) as $key) {
                $page = PageKey::tryFrom($key);
                if ($page !== null && $this->policy->canGrantPage($actor, $page)) {
                    $user->pageAccesses()->create(['page' => $page->value]);
                }
            }

            return $user;
        });

        UserCreated::dispatch($user->id);

        return ['user' => $user, 'plainPassword' => $plain];
    }
}
