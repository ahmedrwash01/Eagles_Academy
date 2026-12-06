<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Models\Player;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class StoreHealthCertificate
{
    public function execute(Player $player, ?UploadedFile $file, ?string $expiresOn): void
    {
        if ($file !== null) {
            $disk = Storage::disk('private');

            if ($player->health_certificate_path !== null && $player->health_certificate_path !== '') {
                $disk->delete($player->health_certificate_path);
            }

            $extension = $file->getClientOriginalExtension() ?: 'jpg';
            $path = $file->storeAs(
                "health-certificates/{$player->id}",
                Str::random(32).'.'.$extension,
                'private',
            );

            $player->forceFill([
                'health_certificate_path' => is_string($path) ? $path : null,
                'health_certificate_uploaded_at' => now(),
                'health_certificate_reviewed_at' => null,
                'health_certificate_reviewed_by' => null,
            ]);
        }

        if ($expiresOn !== null) {
            $player->forceFill([
                'health_certificate_expires_on' => $expiresOn !== '' ? $expiresOn : null,
            ]);
        }

        $player->save();
    }
}
