<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Academy;

use App\Http\Api\V1\Support\MobileUserPayload;
use App\Modules\Academy\Models\Team;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Pitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

final class AcademyInfoController
{
    public function article(string $slug): JsonResponse
    {
        $aliases = [
            'about' => 'about_us',
            'goalkeepers' => 'goalkeeper_school',
        ];
        $candidates = array_values(array_unique([$slug, $aliases[$slug] ?? $slug]));

        $section = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')])
            ->whereIn('key', $candidates)
            ->where('is_visible', true)
            ->first();

        if ($section === null) {
            return response()->json(['message' => __('Not found.')], 404);
        }

        return response()->json([
            'data' => [
                'slug' => $section->key,
                'title' => $section->title,
                'intro' => $section->description ?: $section->body,
                'image' => null,
                'sections' => $section->items->map(static fn (AcademyItem $item): array => [
                    'heading' => $item->title,
                    'body' => $item->subtitle,
                    'bullets' => is_array($item->data['bullets'] ?? null) ? $item->data['bullets'] : [],
                ])->all(),
            ],
        ]);
    }

    public function achievements(): JsonResponse
    {
        $section = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')])
            ->where('key', 'achievements')
            ->first();

        $items = $section === null ? [] : $section->items->map(static fn (AcademyItem $item): array => [
            'year' => (int) ($item->data['year'] ?? now('Africa/Cairo')->year),
            'title' => $item->title,
            'team' => $item->subtitle,
            'rank' => isset($item->data['rank']) ? (int) $item->data['rank'] : null,
        ])->all();

        return response()->json(['data' => $items]);
    }

    public function firstTeam(): JsonResponse
    {
        $section = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')])
            ->where('key', 'first_team')
            ->first();

        $team = Team::withoutBranchScope()
            ->with('coach')
            ->where(static function ($q): void {
                $q->where('name_ar', 'like', '%الفريق الأول%')
                    ->orWhere('name_en', 'like', '%First Team%');
            })
            ->orderBy('id')
            ->first()
            ?? Team::withoutBranchScope()->with('coach')->orderBy('id')->first();
        $squad = $team === null ? [] : Player::withoutBranchScope()
            ->with('team')
            ->where('team_id', $team->id)
            ->where('status', PlayerStatus::Active)
            ->orderBy('jersey_number')
            ->get()
            ->map(static fn (Player $p): array => MobileUserPayload::playerSummary($p))
            ->all();

        $staff = $section === null ? [] : $section->items->map(static fn (AcademyItem $item): array => [
            'name' => $item->title,
            'role' => $item->subtitle,
        ])->all();

        if ($staff === [] && $team?->coach !== null) {
            $staff[] = [
                'name' => $team->coach->name,
                'role' => $team->coach->title,
            ];
        }

        return response()->json([
            'data' => [
                'name' => ($section !== null && $section->title !== '') ? $section->title : ($team !== null ? $team->name : 'First team'),
                'staff' => $staff,
                'squad' => $squad,
            ],
        ]);
    }

    public function pitches(): JsonResponse
    {
        $pitches = Pitch::withoutBranchScope()
            ->orderBy('id')
            ->get()
            ->map(static fn (Pitch $pitch): array => [
                'name' => $pitch->name,
                'surface' => $pitch->surface->value,
                'size' => $pitch->size->value,
                'floodlights' => (bool) $pitch->has_lighting,
                'image' => null,
            ])
            ->all();

        return response()->json(['data' => $pitches]);
    }

    public function programs(): JsonResponse
    {
        $section = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')])
            ->whereIn('key', ['training_programs', 'programs'])
            ->get()
            ->sortBy(static fn (AcademySection $s): int => $s->key === 'training_programs' ? 0 : 1)
            ->first();

        $isEn = app()->getLocale() === 'en';

        $items = $section === null ? [] : $section->items->map(static function (AcademyItem $item) use ($isEn): array {
            $data = $item->data ?? [];
            $ages = isset($data['age_from'], $data['age_to'])
                ? "{$data['age_from']}-{$data['age_to']}"
                : (string) ($data['ages'] ?? '');

            $sessions = $isEn
                ? ($data['sessions_en'] ?? $data['sessions_ar'] ?? null)
                : ($data['sessions_ar'] ?? $data['sessions_en'] ?? null);

            $focusRaw = $data['focus'] ?? ($isEn
                ? ($data['focus_en'] ?? $data['focus_ar'] ?? null)
                : ($data['focus_ar'] ?? $data['focus_en'] ?? null));
            $focus = is_array($focusRaw)
                ? $focusRaw
                : array_values(array_filter(array_map('trim', preg_split('/[\r\n،,]+/u', (string) $focusRaw) ?: [])));

            return [
                'title' => $item->title,
                'ages' => $ages,
                'schedule' => is_string($sessions) && $sessions !== '' ? $sessions : $item->subtitle,
                'monthly_fee' => (float) ($data['monthly_price'] ?? $data['monthly_fee'] ?? 0),
                'focus' => $focus,
            ];
        })->all();

        return response()->json(['data' => $items]);
    }

    public function partners(string $kind): JsonResponse
    {
        $normalized = match ($kind) {
            'sponsor', 'sponsors' => 'sponsor',
            'partner', 'partners' => 'partner',
            default => null,
        };

        if ($normalized === null) {
            return response()->json(['message' => __('Not found.')], 404);
        }

        $sectionKey = $normalized === 'sponsor' ? 'sponsors' : 'partners';
        $section = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')])
            ->where('key', $sectionKey)
            ->first();

        $items = $section === null ? [] : $section->items->map(static fn (AcademyItem $item): array => [
            'name' => $item->title,
            'kind' => $normalized,
            'description' => $item->subtitle,
            'since' => isset($item->data['since']) ? (int) $item->data['since'] : null,
            'logo' => $item->image_path ? Storage::disk('public')->url($item->image_path) : null,
        ])->all();

        return response()->json(['data' => $items]);
    }

    public function contact(): JsonResponse
    {
        $section = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')])
            ->whereIn('key', ['contact_numbers', 'contact'])
            ->get()
            ->sortBy(static fn (AcademySection $s): int => $s->key === 'contact_numbers' ? 0 : 1)
            ->first();

        $socialsSection = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')])
            ->whereIn('key', ['our_pages', 'socials'])
            ->get()
            ->sortBy(static fn (AcademySection $s): int => $s->key === 'our_pages' ? 0 : 1)
            ->first();

        $socials = $socialsSection === null ? [] : $socialsSection->items->map(static fn (AcademyItem $item): array => [
            'platform' => strtolower((string) ($item->data['platform'] ?? $item->title)),
            'handle' => $item->subtitle !== '' ? $item->subtitle : $item->title,
            'url' => (string) ($item->data['url'] ?? ''),
        ])->all();

        $phones = [];
        $whatsapp = $section?->cta_value;
        $email = null;
        $address = $section !== null ? ($section->description ?? '') : '';
        $hours = $section !== null ? ($section->body ?? '') : '';

        if ($section !== null) {
            $hasTypedItems = $section->items->contains(static fn (AcademyItem $item): bool => isset($item->data['kind']) || isset($item->data['type']));

            if ($hasTypedItems) {
                foreach ($section->items as $item) {
                    $kind = (string) ($item->data['kind'] ?? $item->data['type'] ?? '');
                    $value = (string) ($item->data['value'] ?? $item->title);
                    if ($value === '') {
                        continue;
                    }
                    match ($kind) {
                        'phone' => $phones[] = $value,
                        'whatsapp' => $whatsapp ??= $value,
                        'email' => $email ??= $value,
                        'address' => $address = $address !== '' ? $address : $value,
                        'hours' => $hours = $hours !== '' ? $hours : $value,
                        default => null,
                    };
                }
            } else {
                $phones = $section->items->pluck('title')->filter()->values()->all();
            }
        }

        return response()->json([
            'data' => [
                'phones' => $phones,
                'whatsapp' => $whatsapp,
                'email' => $email,
                'address' => $address,
                'hours' => $hours,
                'socials' => $socials,
            ],
        ]);
    }

    public function events(): JsonResponse
    {
        $events = ForumEvent::withoutBranchScope()
            ->where('status', EventStatus::Published)
            ->where('starts_at', '>=', now('Africa/Cairo')->utc())
            ->orderBy('starts_at')
            ->get()
            ->map(static fn (ForumEvent $event): array => [
                'id' => (string) $event->id,
                'title' => $event->title,
                'date' => $event->starts_at->copy()->timezone('Africa/Cairo')->toIso8601String(),
                'place' => $event->location,
                'description' => $event->description,
            ])
            ->all();

        return response()->json(['data' => $events]);
    }
}
