<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Complaints\Enums\ComplaintSource;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Complaints\Events\ComplaintCreated;
use App\Modules\Complaints\Events\ComplaintReplied;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Complaints\Models\ComplaintCategory;
use App\Modules\Players\Models\Guardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function complaintsAdmin(): array
{
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);

    return [$owner, $branch];
}

it('logs a complaint from dashboard and searches guardians', function (): void {
    Event::fake([ComplaintCreated::class]);
    [$owner, $branch] = complaintsAdmin();
    $category = ComplaintCategory::factory()->create();
    $guardian = Guardian::factory()->create(['name' => 'أحمد محمود', 'phone' => '01012345678']);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->getJson(route('content.guardians.search', ['q' => '01012345678']))
        ->assertOk()
        ->assertJsonFragment(['id' => $guardian->id, 'name' => 'أحمد محمود']);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('content.complaints.store'), [
            'type' => ComplaintType::Suggestion->value,
            'category_id' => $category->id,
            'guardian_id' => $guardian->id,
            'subject' => 'اقتراح تدريب صباحي',
            'body' => 'تفاصيل الاقتراح',
        ])
        ->assertRedirect();

    $complaint = Complaint::withoutBranchScope()->firstOrFail();
    expect($complaint->source)->toBe(ComplaintSource::Dashboard);
    expect($complaint->reference)->toStartWith('NS-');
    Event::assertDispatched(ComplaintCreated::class);
});

it('replies to a complaint transitions status and updates status explicitly', function (): void {
    Event::fake([ComplaintReplied::class]);
    [$owner, $branch] = complaintsAdmin();
    $complaint = Complaint::factory()->create([
        'branch_id' => $branch->id,
        'status' => ComplaintStatus::New,
    ]);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('content.complaints.reply', $complaint), [
            'body' => 'تم استلام الشكوى وجاري المراجعة.',
        ])
        ->assertRedirect();

    $fresh = Complaint::withoutBranchScope()->findOrFail($complaint->id);
    expect($fresh->status)->toBe(ComplaintStatus::InProgress);
    expect($fresh->replies()->count())->toBe(1);
    Event::assertDispatched(ComplaintReplied::class);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->patch(route('content.complaints.status', $complaint), [
            'status' => ComplaintStatus::Resolved->value,
        ])
        ->assertRedirect();

    expect(Complaint::withoutBranchScope()->findOrFail($complaint->id)->status)->toBe(ComplaintStatus::Resolved);
});

it('manages complaint categories and enforces branch scoping', function (): void {
    [$owner, $branchA] = complaintsAdmin();
    $branchB = Branch::factory()->create();

    Complaint::factory()->create(['branch_id' => $branchA->id, 'subject' => 'Branch A Subject']);
    Complaint::factory()->create(['branch_id' => $branchB->id, 'subject' => 'Branch B Subject']);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branchA->id])
        ->get(route('content.complaints.index'))
        ->assertOk()
        ->assertSee('Branch A Subject')
        ->assertDontSee('Branch B Subject');

    $this->actingAs($owner)
        ->post(route('content.complaint-categories.store'), [
            'name_ar' => 'النقل',
            'name_en' => 'Transport',
        ])
        ->assertRedirect();

    $category = ComplaintCategory::query()->where('name_en', 'Transport')->firstOrFail();

    $this->actingAs($owner)
        ->post(route('content.complaint-categories.archive', $category))
        ->assertRedirect();

    expect($category->fresh()->archived_at)->not->toBeNull();
});
