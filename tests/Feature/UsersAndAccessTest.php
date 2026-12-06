<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Enums\PermissionTemplate;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\UserPolicyService;
use Illuminate\Support\Facades\DB;

it('enforces privilege safety in UserPolicyService', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    $admin = User::factory()->create(['branch_id' => $branch->id]);
    $admin->pageAccesses()->createMany([
        ['page' => PageKey::Users->value],
        ['page' => PageKey::Players->value],
    ]);
    $staff = User::factory()->create(['branch_id' => $branch->id]);

    $policy = app(UserPolicyService::class);

    expect($policy->canView($admin, $owner))->toBeFalse()
        ->and($policy->canEdit($admin, $owner))->toBeFalse()
        ->and($policy->canEditPages($admin, $admin))->toBeFalse()
        ->and($policy->canGrantPage($admin, PageKey::Users))->toBeFalse()
        ->and($policy->canGrantPage($admin, PageKey::Finance))->toBeFalse()
        ->and($policy->canGrantPage($admin, PageKey::Players))->toBeTrue()
        ->and($policy->canSuspend($admin, $admin))->toBeFalse()
        ->and($policy->canSuspend($admin, $staff))->toBeTrue()
        ->and($policy->canGrantPage($owner, PageKey::Users))->toBeTrue();
});

it('allows owner to create user with one-time password and forces change on login', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);

    $response = $this->actingAs($owner)->post(route('users.store'), [
        'name' => 'Mona Sami',
        'username' => 'mona.sami',
        'job_title' => 'Reception',
        'branch_id' => $branch->id,
        'pages' => array_map(static fn (PageKey $p): string => $p->value, PermissionTemplate::Reception->pages()),
    ]);

    $response->assertRedirect(route('users.index'))
        ->assertSessionHas('one_time_password');

    $plain = (string) session('one_time_password');
    expect(strlen($plain))->toBe(12);

    $created = User::query()->where('username', 'mona.sami')->firstOrFail();
    expect($created->must_change_password)->toBeTrue()
        ->and($created->pageAccesses()->count())->toBe(7);

    $this->actingAs($created)->get(route('dashboard.home'))
        ->assertRedirect(route('account.password.edit'));

    $this->actingAs($created)->put(route('account.password.update'), [
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])->assertRedirect();

    expect($created->fresh()->must_change_password)->toBeFalse();
});

it('prevents non-owner from editing owner or granting users page', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    $admin = User::factory()->create(['branch_id' => $branch->id]);
    $admin->pageAccesses()->create(['page' => PageKey::Users->value]);
    $target = User::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($admin)->patch(route('users.update', $owner), [
        'name' => 'Hacked',
        'username' => $owner->username,
    ])->assertSessionHasErrors('user');

    $this->actingAs($admin)->put(route('users.pages', $target), [
        'pages' => [PageKey::Users->value, PageKey::Players->value],
    ])->assertRedirect(route('users.index'));

    expect($target->pageAccesses()->pluck('page')->all())->toBe([]);
});

it('invalidates user sessions on suspend and promotes via command', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    $staff = User::factory()->create(['branch_id' => $branch->id]);

    DB::table('sessions')->insert([
        'id' => 'sess-123',
        'user_id' => $staff->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    $this->actingAs($owner)->post(route('users.suspend', $staff))
        ->assertRedirect(route('users.index'));

    expect($staff->fresh()->is_active)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $staff->id)->count())->toBe(0);

    $this->artisan('access:make-owner', ['username' => $staff->username])
        ->assertSuccessful();

    expect($staff->fresh()->is_owner)->toBeTrue();
});
