<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Http\Controllers;

use App\Modules\Academy\Models\Competition;
use App\Modules\Access\Models\User;
use App\Modules\Tournaments\Actions\AddTransfer;
use App\Modules\Tournaments\Actions\RemoveTransfer;
use App\Modules\Tournaments\Http\Requests\StoreTransferRequest;
use App\Modules\Tournaments\Models\CompetitionTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

final class TransferController
{
    public function store(StoreTransferRequest $request, Competition $competition, AddTransfer $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $action->handle(
            $competition,
            $request->string('player_name')->trim()->toString(),
            $request->string('from_club')->trim()->toString(),
            $request->string('to_club')->trim()->toString(),
            Carbon::parse($request->string('transferred_on')->toString()),
            $request->filled('note') ? $request->string('note')->trim()->toString() : null,
            $user->id,
        );

        return redirect()->route('content.tournaments.index', ['item' => $competition->id])
            ->with('status', __('tournaments::messages.flash.transfer_added'));
    }

    public function destroy(Competition $competition, CompetitionTransfer $transfer, RemoveTransfer $action): RedirectResponse
    {
        $action->handle($transfer);

        return redirect()->route('content.tournaments.index', ['item' => $competition->id])
            ->with('status', __('tournaments::messages.flash.transfer_removed'));
    }
}
