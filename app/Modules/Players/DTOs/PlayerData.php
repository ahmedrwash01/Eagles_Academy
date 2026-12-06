<?php

declare(strict_types=1);

namespace App\Modules\Players\DTOs;

use App\Modules\Players\Enums\Position;
use Illuminate\Http\UploadedFile;

final readonly class PlayerData
{
    public function __construct(
        public string $name,
        public string $birthDate,
        public ?Position $position,
        public ?int $jerseyNumber,
        public ?int $teamId,
        public ?int $kitSize,
        public ?UploadedFile $healthCertificate,
        public ?string $healthCertificateExpiresOn,
        public bool $activateNow = false,
    ) {}
}
