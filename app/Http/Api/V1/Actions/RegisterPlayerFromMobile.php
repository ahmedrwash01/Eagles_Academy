<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Actions;

use App\Modules\Academy\Models\Branch;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\Position;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final readonly class RegisterPlayerFromMobile
{
    public function __construct(
        private SettingsRepository $settings,
    ) {}

    /** @return array<string, mixed> */
    public function baseRules(): array
    {
        $minAge = $this->settings->int(SettingKey::RegistrationMinAge);
        $maxAge = $this->settings->int(SettingKey::RegistrationMaxAge);
        $kitSizes = $this->settings->intList(SettingKey::KitSizes);
        $certRequired = $this->settings->bool(SettingKey::HealthCertificateRequired);

        $allowedPositions = array_unique([
            ...array_column(Position::cases(), 'value'),
            'forward',
        ]);

        return [
            'player_name' => ['required', 'string', 'min:3', 'max:60'],
            'age' => ['required', 'integer', "between:{$minAge},{$maxAge}"],
            'kit_size' => ['required', 'integer', Rule::in($kitSizes)],
            'position' => ['required', 'string', Rule::in($allowedPositions)],
            'branch' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(static fn ($q) => $q->where('is_active', true)),
            ],
            'health_certificate' => [
                $certRequired ? 'required' : 'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function createPlayer(
        Guardian $guardian,
        array $validated,
        Request $request,
    ): Player {
        $branch = Branch::query()->where('is_active', true)->findOrFail((int) $validated['branch']);
        $birthDate = now('Africa/Cairo')->subYears((int) $validated['age'])->startOfDay();

        $certificatePath = null;
        if ($request->hasFile('health_certificate')) {
            /** @var UploadedFile $cert */
            $cert = $request->file('health_certificate');
            $certificatePath = $cert->store('health-certificates', 'local');
        }

        $rawPosition = (string) $validated['position'];
        $position = $rawPosition === 'forward'
            ? Position::Striker
            : Position::from($rawPosition);

        return DB::transaction(static function () use ($guardian, $branch, $validated, $birthDate, $certificatePath, $position): Player {
            return Player::query()->create([
                'branch_id' => $branch->id,
                'guardian_id' => $guardian->id,
                'name' => trim((string) $validated['player_name']),
                'birth_date' => $birthDate->toDateString(),
                'position' => $position,
                'kit_size' => (int) $validated['kit_size'],
                'status' => PlayerStatus::Pending,
                'registered_via' => RegistrationSource::App,
                'health_certificate_path' => $certificatePath,
                'health_certificate_uploaded_at' => $certificatePath !== null ? now() : null,
                'joined_at' => now(),
            ]);
        });
    }
}
