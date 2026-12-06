<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\Position;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

final class DemoPlayersSeeder
{
    /** @var list<string> */
    private array $firstNames = ['يوسف', 'عمر', 'كريم', 'آدم', 'زين', 'مالك', 'أنس', 'حمزة', 'سيف', 'ياسين', 'علي', 'مازن', 'تميم', 'راشد'];

    /** @var list<string> */
    private array $lastNames = ['أحمد', 'محمد', 'طارق', 'حسن', 'خالد', 'إبراهيم', 'محمود', 'سمير', 'مصطفى', 'هاني', 'شريف', 'عادل'];

    /** @var list<string> */
    private array $addresses = ['الحي الخامس، مدينة العبور', 'الحي الأول، العبور', 'الجولف سيتي، العبور', 'حي الشباب، العبور'];

    /**
     * @param  Collection<int, Team>  $teams
     */
    public function seed(Branch $branch, Collection $teams): void
    {
        if (Player::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $certPath = $this->ensureSampleCertificate();

        $activePlayers = $this->seedActiveAndInactivePlayers($branch, $teams, $certPath);
        app(DemoPendingPlayersSeeder::class)->seed($branch, $teams, $this, $certPath);
        app(DemoProfileHistorySeeder::class)->seed($activePlayers, $teams);
    }

    public function arabicName(int $seed): string
    {
        $first = $this->firstNames[$seed % count($this->firstNames)];
        $middle = $this->lastNames[(int) ($seed / count($this->firstNames)) % count($this->lastNames)];
        $last = $this->lastNames[($seed + 3) % count($this->lastNames)];

        return "{$first} {$middle} {$last}";
    }

    public function phoneFor(int $seed): string
    {
        return '010'.str_pad((string) (10000000 + ($seed * 7919) % 89999999), 8, '0', STR_PAD_LEFT);
    }

    public function addressFor(int $seed): string
    {
        return $this->addresses[$seed % count($this->addresses)];
    }

    public function ensureSampleCertificate(): string
    {
        $path = 'certificates/demo-health-cert.png';
        if (! Storage::disk('private')->exists($path)) {
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAIAAAACUFjqAAAAFklEQVR4nGP8z4ADMDKikv9R+f8YAwB9fwIC6s33/gAAAABJRU5ErkJggg==');
            Storage::disk('private')->put($path, $png);
        }

        return $path;
    }

    /**
     * @param  Collection<int, Team>  $teams
     * @return Collection<int, Player>
     */
    private function seedActiveAndInactivePlayers(Branch $branch, Collection $teams, string $certPath): Collection
    {
        $active = collect();
        $now = now();
        $lastGuardian = null;

        for ($i = 0; $i < 214; $i++) {
            $guardian = ($lastGuardian !== null && $i % 15 === 0)
                ? $lastGuardian
                : Guardian::query()->create(['name' => $this->arabicName($i + 50), 'phone' => $this->phoneFor($i), 'address' => $this->addressFor($i)]);
            $lastGuardian = $guardian;

            $team = $teams[$i % $teams->count()];
            $jersey = intdiv($i, $teams->count()) + 1;
            $activatedAt = $i < 16 ? $now->copy()->startOfMonth()->addDays($i % max(1, $now->day)) : $now->copy()->subMonths(($i % 5) + 1);
            $cert = $this->certificateAttributes($i, $certPath, $activatedAt);

            $active->push(Player::withoutBranchScope()->create([
                'branch_id' => $branch->id,
                'guardian_id' => $guardian->id,
                'team_id' => $team->id,
                'name' => $this->arabicName($i),
                'birth_date' => $now->copy()->subYears($team->age_min + ($i % 2))->toDateString(),
                'position' => Position::cases()[$i % 5],
                'jersey_number' => $jersey <= 99 ? $jersey : null,
                'kit_size' => [8, 10, 11, 12, 14][$i % 5],
                'status' => PlayerStatus::Active,
                'registered_via' => RegistrationSource::App,
                'joined_at' => $activatedAt,
                'activated_at' => $activatedAt,
                ...$cert,
            ]));
        }

        foreach ([PlayerStatus::Suspended, PlayerStatus::Frozen] as $idx => $status) {
            $guardian = Guardian::query()->create(['name' => $this->arabicName(350 + $idx), 'phone' => $this->phoneFor(300 + $idx), 'address' => $this->addressFor($idx)]);
            Player::withoutBranchScope()->create([
                'branch_id' => $branch->id,
                'guardian_id' => $guardian->id,
                'team_id' => $teams[$idx]->id,
                'name' => $this->arabicName(300 + $idx),
                'birth_date' => $now->copy()->subYears(12)->toDateString(),
                'position' => Position::Midfielder,
                'kit_size' => 12,
                'status' => $status,
                'registered_via' => RegistrationSource::Manual,
                'joined_at' => $now->copy()->subMonths(4),
                'suspension_reason' => $status === PlayerStatus::Suspended ? 'انقطاع متكرر عن التدريبات' : null,
            ]);
        }

        return $active;
    }

    /**
     * @return array<string, mixed>
     */
    private function certificateAttributes(int $index, string $certPath, Carbon $activatedAt): array
    {
        return match ($index % 4) {
            0 => ['health_certificate_path' => $certPath, 'health_certificate_uploaded_at' => $activatedAt, 'health_certificate_reviewed_at' => $activatedAt->copy()->addDay(), 'health_certificate_expires_on' => now()->addMonths(8)->toDateString()],
            1 => ['health_certificate_path' => $certPath, 'health_certificate_uploaded_at' => $activatedAt, 'health_certificate_expires_on' => now()->addMonths(6)->toDateString()],
            2 => ['health_certificate_path' => $certPath, 'health_certificate_uploaded_at' => $activatedAt->copy()->subYear(), 'health_certificate_expires_on' => now()->subDays(10)->toDateString()],
            default => [],
        };
    }
}
