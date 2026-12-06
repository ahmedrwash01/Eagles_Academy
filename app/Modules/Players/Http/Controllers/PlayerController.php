<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Queries\PlayerBillingStates;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Players\Actions\CreatePlayer;
use App\Modules\Players\Actions\UpdatePlayer;
use App\Modules\Players\Exceptions\PlayerCannotBeActivated;
use App\Modules\Players\Http\Requests\PlayerIndexRequest;
use App\Modules\Players\Http\Requests\StorePlayerRequest;
use App\Modules\Players\Http\Requests\UpdatePlayerRequest;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Services\ProfileHeaderBadgeRegistry;
use App\Modules\Players\Profile\Services\ProfileSectionRegistry;
use App\Modules\Players\Queries\PlayerCounts;
use App\Modules\Players\Queries\PlayerFormOptions;
use App\Modules\Players\Queries\PlayerIndexQuery;
use App\Modules\Players\Queries\TeamTrainingDays;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class PlayerController
{
    public function index(
        PlayerIndexRequest $request,
        PlayerIndexQuery $indexQuery,
        PlayerCounts $counts,
        PlayerFormOptions $options,
        TeamTrainingDays $trainingDays,
        PlayerBillingStates $billingStates,
    ): View {
        $filters = $request->filters();
        $players = $indexQuery->build($filters)->paginate(10)->withQueryString();
        $allOptions = $options->all();

        $playerIds = $players->getCollection()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $teamIds = $players->getCollection()->pluck('team_id')->filter()->unique()->map(fn (mixed $id): int => (int) $id)->values()->all();

        return view('players::index', [
            'players' => $players,
            'filters' => $filters,
            'counts' => $counts->summary(),
            'teams' => $allOptions['teams'],
            'coaches' => $allOptions['coaches'],
            'ages' => $allOptions['ages'],
            'trainingByTeam' => $trainingDays->forTeams($teamIds),
            'billingByPlayer' => $billingStates->forPlayers($playerIds),
        ]);
    }

    public function create(PlayerFormOptions $options): View
    {
        $allOptions = $options->all();

        return view('players::create', [
            'teams' => $allOptions['teams'],
            'kitSizes' => $allOptions['kitSizes'],
            'positions' => $allOptions['positions'],
            'certificateRequired' => $allOptions['healthCertificateRequired'],
        ]);
    }

    public function store(StorePlayerRequest $request, CreatePlayer $action): RedirectResponse
    {
        try {
            $player = $action->execute(
                $request->toPlayerData($request->boolean('activate_now')),
                $request->toGuardianData(),
            );
        } catch (PlayerCannotBeActivated $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('players.show', $player)
            ->with('success', __('players::messages.created', ['name' => $player->name]));
    }

    public function show(
        Request $request,
        Player $player,
        ProfileSectionRegistry $sections,
        ProfileHeaderBadgeRegistry $headerBadges,
        PlayerBillingStates $billingStates,
        AccessService $access,
        BillingRulesProvider $billingRules,
    ): View {
        $player->load(['guardian', 'team.coach', 'kitDeliveries', 'healthCertificateReviewer:id,name']);

        /** @var User $user */
        $user = $request->user();
        $canManageSubscriptions = $access->canAccess($user, PageKey::Subscriptions);

        return view('players::show', [
            'player' => $player,
            'billing' => $billingStates->forPlayers([$player->id])[$player->id] ?? null,
            'slots' => $sections->groupedFor($user, $player),
            'headerBadges' => $headerBadges->for($user, $player),
            'canManageSubscriptions' => $canManageSubscriptions,
            'canAccessPos' => $access->canAccess($user, PageKey::Pos),
            'activeFreeze' => $canManageSubscriptions
                ? SubscriptionFreeze::query()->where('player_id', $player->id)->whereNull('ended_at')->latest('id')->first()
                : null,
            'freezeMaxDays' => $billingRules->get()->freezeMaxDays,
        ]);
    }

    public function edit(Player $player, PlayerFormOptions $options): View
    {
        $player->load('guardian');
        $allOptions = $options->all();

        return view('players::edit', [
            'player' => $player,
            'teams' => $allOptions['teams'],
            'kitSizes' => $allOptions['kitSizes'],
            'positions' => $allOptions['positions'],
            'certificateRequired' => $allOptions['healthCertificateRequired'],
        ]);
    }

    public function update(UpdatePlayerRequest $request, Player $player, UpdatePlayer $action): RedirectResponse
    {
        $action->execute($player, $request->toPlayerData(), $request->toGuardianData());

        return redirect()->route('players.show', $player)
            ->with('success', __('players::messages.updated', ['name' => $player->name]));
    }
}
