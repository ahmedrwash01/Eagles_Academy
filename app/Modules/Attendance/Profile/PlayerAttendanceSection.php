<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Profile;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Support\AttendanceRules;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Enums\ProfileSlot;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Support\Season;

final readonly class PlayerAttendanceSection implements ProfileSection
{
    public function __construct(private SettingsRepository $settings) {}

    public function key(): string
    {
        return 'attendance';
    }

    public function page(): PageKey
    {
        return PageKey::Attendance;
    }

    public function slot(): ProfileSlot
    {
        return ProfileSlot::Bottom;
    }

    public function order(): int
    {
        return 30;
    }

    public function view(): string
    {
        return 'attendance::sections.player-attendance';
    }

    /**
     * @return array<string, mixed>
     */
    public function data(Player $player): array
    {
        $seasonStart = Season::start();
        $seasonEnd = Season::end();

        $counts = AttendanceRecord::query()
            ->join('attendance_sheets', 'attendance_sheets.id', '=', 'attendance_records.sheet_id')
            ->where('attendance_records.player_id', $player->id)
            ->whereBetween('attendance_sheets.recorded_at', [$seasonStart, $seasonEnd])
            ->groupBy('attendance_records.status')
            ->selectRaw('attendance_records.status, COUNT(*) as aggregate')
            ->pluck('aggregate', 'attendance_records.status');

        $present = (int) ($counts[AttendanceStatus::Present->value] ?? 0);
        $excused = (int) ($counts[AttendanceStatus::Excused->value] ?? 0);
        $absent = (int) ($counts[AttendanceStatus::Absent->value] ?? 0);
        $totalSessions = $present + $excused + $absent;

        $lastRating = Rating::query()
            ->with('scores.criterion')
            ->where('player_id', $player->id)
            ->whereNotNull('published_at')
            ->orderByDesc('period')
            ->first();

        return [
            'rate' => AttendanceRules::rate($present, $excused, $absent),
            'sessionsCount' => $totalSessions,
            'lastRating' => $lastRating,
            'showNote' => $this->settings->bool(SettingKey::RatingsShowCoachNote),
        ];
    }
}
