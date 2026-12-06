<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Actions\RequestHealthCertificateUpdate;
use App\Modules\Players\Actions\ReviewHealthCertificate;
use App\Modules\Players\Exceptions\InvalidPlayerTransition;
use App\Modules\Players\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class HealthCertificateController
{
    public function show(Player $player): StreamedResponse
    {
        $path = $player->health_certificate_path;
        $disk = Storage::disk('private');

        abort_if($path === null || $path === '' || ! $disk->exists($path), 404);

        return $disk->response($path);
    }

    public function review(Player $player, ReviewHealthCertificate $action): RedirectResponse
    {
        try {
            $action->execute($player);
        } catch (InvalidPlayerTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('players::messages.certificate.reviewed_toast'));
    }

    public function requestUpdate(Player $player, RequestHealthCertificateUpdate $action): RedirectResponse
    {
        $action->execute($player);

        return back()->with('success', __('players::messages.certificate.update_requested_toast'));
    }
}
