@use('App\Modules\Shared\Support\Format')
@use('App\Modules\Training\Enums\LineupStatus')

<x-ui::card>
  <div class="flex items-start justify-between gap-3">
    <div class="min-w-0 space-y-1">
      <p class="text-[13px] font-semibold text-content-muted">{{ __('dashboard::messages.alerts.fixture_title') }}</p>
      @if ($fixture)
        <p class="truncate font-heading text-[17px] font-extrabold text-content">
          {{ __('dashboard::messages.alerts.fixture_vs', ['team' => $fixture->team->name, 'opponent' => $fixture->opponent]) }}
        </p>
        <p class="text-[12.5px] text-content-muted">
          {{ Format::date($fixture->kickoff_at, 'l H:i') }}
          ·
          @if ($fixture->lineup_status === LineupStatus::Draft)
            {{ __('dashboard::messages.alerts.fixture_lineup_draft', ['coach' => $fixture->lineupUpdater?->name ?? '—']) }}
          @elseif ($fixture->lineup_status === LineupStatus::Published)
            {{ __('dashboard::messages.alerts.fixture_lineup_published') }}
          @else
            {{ __('dashboard::messages.alerts.fixture_lineup_none') }}
          @endif
        </p>
        <a href="{{ route('lineup.show', $fixture) }}" class="inline-flex items-center gap-1 pt-1 text-[12.5px] font-semibold text-brand hover:underline">
          <span>{{ __('dashboard::messages.alerts.fixture_link') }}</span>
          <x-lucide-chevron-right class="size-3.5 rtl-flip" />
        </a>
      @else
        <p class="text-[13.5px] text-content-muted">{{ __('dashboard::messages.alerts.fixture_empty') }}</p>
      @endif
    </div>

    <div class="flex size-10 shrink-0 items-center justify-center rounded-control border border-pitch/25 bg-pitch/10 text-pitch">
      <x-lucide-trophy class="size-5" />
    </div>
  </div>
</x-ui::card>
