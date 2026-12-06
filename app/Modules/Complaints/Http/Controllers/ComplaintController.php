<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Http\Controllers;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Complaints\Actions\ChangeComplaintStatus;
use App\Modules\Complaints\Actions\CreateComplaint;
use App\Modules\Complaints\Actions\ReplyToComplaint;
use App\Modules\Complaints\Enums\ComplaintSource;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Complaints\Http\Requests\ReplyComplaintRequest;
use App\Modules\Complaints\Http\Requests\StoreComplaintRequest;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Complaints\Models\ComplaintCategory;
use App\Modules\Complaints\Queries\ComplaintsList;
use App\Modules\Content\Services\ContentTabRegistry;
use App\Modules\Shared\Support\WhatsAppLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ComplaintController
{
    public function index(
        Request $request,
        ComplaintsList $list,
        ContentTabRegistry $tabs,
        AccessService $access,
    ): View {
        $status = $request->has('status')
            ? ($request->string('status')->toString() ?: 'all')
            : ComplaintStatus::New->value;
        $type = $request->string('type')->toString() ?: null;
        $categoryId = $request->integer('category_id') ?: null;
        $search = $request->string('search')->toString() ?: null;
        $selectedId = $request->integer('complaint');

        $complaints = $list->paginate($status, $type, $categoryId, $search);
        $selected = $selectedId > 0
            ? Complaint::query()->with(['guardian', 'player', 'category', 'replier', 'replies.author'])->find($selectedId)
            : null;
        $categories = ComplaintCategory::query()->ordered()->get();

        /** @var User $user */
        $user = $request->user();

        $phone = $selected?->guardian?->phone;
        $whatsappUrl = $selected !== null && filled($phone)
            ? WhatsAppLink::url((string) $phone, __('complaints::messages.whatsapp_intro', ['reference' => $selected->reference]))
            : null;

        return view('complaints::index', [
            'tabs' => $tabs->all(),
            'activeTab' => 'complaints',
            'complaints' => $complaints,
            'statusCounts' => $list->statusCounts(),
            'filters' => [
                'status' => $status,
                'type' => $type,
                'category_id' => $categoryId,
                'search' => $search,
            ],
            'types' => ComplaintType::cases(),
            'statuses' => ComplaintStatus::cases(),
            'categories' => $categories,
            'activeCategories' => $categories->whereNull('archived_at'),
            'selected' => $selected,
            'whatsappUrl' => $whatsappUrl,
            'canOpenAcademyPages' => $access->canAccess($user, PageKey::AcademyPages),
        ]);
    }

    public function store(
        StoreComplaintRequest $request,
        CurrentBranch $currentBranch,
        CreateComplaint $action,
    ): RedirectResponse {
        $complaint = $action->handle(
            branchId: $currentBranch->id(),
            type: ComplaintType::from($request->string('type')->toString()),
            categoryId: $request->integer('category_id'),
            subject: $request->string('subject')->trim()->toString(),
            body: $request->string('body')->trim()->toString(),
            guardianId: $request->filled('guardian_id') ? $request->integer('guardian_id') : null,
            playerId: $request->filled('player_id') ? $request->integer('player_id') : null,
            source: ComplaintSource::Dashboard,
        );

        return redirect()
            ->route('content.complaints.index', ['status' => ComplaintStatus::New->value, 'complaint' => $complaint->id])
            ->with('status', __('complaints::messages.flash.created'));
    }

    public function reply(
        ReplyComplaintRequest $request,
        Complaint $complaint,
        ReplyToComplaint $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $status = $request->filled('status')
            ? ComplaintStatus::from($request->string('status')->toString())
            : null;

        $action->handle($complaint, $user->id, $request->string('body')->trim()->toString(), $status);

        return redirect()
            ->route('content.complaints.index', [
                'status' => $complaint->fresh()->status->value,
                'complaint' => $complaint->id,
            ])
            ->with('status', __('complaints::messages.flash.replied'));
    }

    public function status(
        Request $request,
        Complaint $complaint,
        ChangeComplaintStatus $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(ComplaintStatus::class)],
        ]);

        $next = ComplaintStatus::from((string) $validated['status']);
        $action->handle($complaint, $next);

        return redirect()
            ->route('content.complaints.index', ['status' => $next->value, 'complaint' => $complaint->id])
            ->with('status', __('complaints::messages.flash.status_updated'));
    }
}
