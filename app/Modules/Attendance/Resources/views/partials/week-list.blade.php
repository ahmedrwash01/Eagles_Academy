@use('App\Modules\Shared\Support\Format')
@props(['weekData', 'selectedKey' => null])

<x-ui::card>
  <x-slot:header>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 class="font-heading text-[16px] font-extrabold text-content">{{ __('attendance::messages.week.heading') }}</h2>

      <div class="inline-flex items-center gap-1.5">
        <x-ui::button tag="a" :href="route('attendance.index', array_merge(request()->except('entry'), ['week' => $weekData['prevWeek']]))" variant="secondary" size="sm">
          {{ __('attendance::messages.week.prev') }}
        </x-ui::button>
        <x-ui::button tag="a" :href="route('attendance.index', request()->except(['week', 'entry']))" variant="secondary" size="sm">
          {{ __('attendance::messages.week.today') }}
        </x-ui::button>
        <x-ui::button tag="a" :href="route('attendance.index', array_merge(request()->except('entry'), ['week' => $weekData['nextWeek']]))" variant="secondary" size="sm">
          {{ __('attendance::messages.week.next') }}
        </x-ui::button>
      </div>
    </div>
  </x-slot:header>

  @if ($weekData['rows']->isEmpty())
    <p class="py-8 text-center text-[13.5px] text-content-muted">{{ __('attendance::messages.week.empty') }}</p>
  @else
    <div class="divide-y divide-divider">
      @foreach ($weekData['rows'] as $row)
        @php($entry = $row['entry'])
        <a
          href="{{ route('attendance.index', array_merge(request()->query(), ['entry' => $row['key']])) }}"
          @class([
            'flex items-center justify-between gap-3 rounded-control px-3 py-3 transition hover:bg-surface-muted/70',
            'bg-brand-soft/40 border border-brand-border' => $selectedKey === $row['key'],
          ])
        >
          <div class="min-w-0 space-y-0.5">
            <p class="truncate text-[14px] font-semibold text-content">{{ $entry->title }}</p>
            <p class="truncate text-[12px] text-content-muted">
              {{ Format::date($entry->startsAt, 'D j M') }} · {{ $entry->startsAt->format('H:i') }}
              @if ($entry->subtitle() !== '')
                · {{ $entry->subtitle() }}
              @endif
            </p>
          </div>

          <div class="flex shrink-0 flex-col items-end gap-1">
            @if ($row['state'] === 'recorded')
              <span class="text-[12px] font-semibold text-content">
                {{ __('attendance::messages.week.counts', ['present' => $row['present'], 'absences' => $row['absences']]) }}
              </span>
              <x-ui::badge variant="neutral">{{ __($row['badgeKey']) }}</x-ui::badge>
            @elseif ($row['state'] === 'unrecorded')
              <x-ui::badge variant="red">{{ __('attendance::messages.week.not_recorded') }}</x-ui::badge>
            @else
              <x-ui::badge variant="neutral">{{ __('attendance::messages.week.upcoming') }}</x-ui::badge>
            @endif
          </div>
        </a>
      @endforeach
    </div>
  @endif
</x-ui::card>
