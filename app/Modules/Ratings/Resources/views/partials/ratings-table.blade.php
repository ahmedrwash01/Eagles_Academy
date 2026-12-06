@use('App\Modules\Shared\Support\Format')
@props(['ratingsData', 'period', 'prevMonth', 'nextMonth', 'selectedTeamId', 'sort', 'direction', 'ratingSettings'])

@php
  $nextDir = fn (string $col): string => ($sort === $col && $direction === 'asc') ? 'desc' : 'asc';
  $criteria = $ratingsData['criteria'];
@endphp

<x-ui::card class="mt-8">
  <x-slot:header>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-3">
        <h2 class="font-heading text-[17px] font-extrabold text-content">{{ __('ratings::messages.table.title') }}</h2>

        <div class="inline-flex items-center gap-1.5">
          <x-ui::button tag="a" :href="route('attendance.index', array_merge(request()->except('page'), ['month' => $prevMonth]))" variant="secondary" size="sm">
            <x-lucide-chevron-left class="size-4 rtl-flip" />
          </x-ui::button>
          <span class="px-2 text-[13.5px] font-semibold text-content">{{ Format::date($period, 'F Y') }}</span>
          <x-ui::button tag="a" :href="route('attendance.index', array_merge(request()->except('page'), ['month' => $nextMonth]))" variant="secondary" size="sm">
            <x-lucide-chevron-right class="size-4 rtl-flip" />
          </x-ui::button>
        </div>
      </div>

      @if (! $ratingSettings['publishImmediately'] && $ratingsData['hasDrafts'])
        <form method="POST" action="{{ route('ratings.publish-all') }}">
          @csrf
          <input type="hidden" name="period" value="{{ $period->format('Y-m') }}">
          <x-ui::button type="submit" variant="primary" size="sm">{{ __('ratings::messages.table.publish_all') }}</x-ui::button>
        </form>
      @endif
    </div>
  </x-slot:header>

  <div class="mb-4 flex flex-wrap gap-1.5">
    <a
      href="{{ route('attendance.index', array_merge(request()->except(['team', 'page']), ['month' => $period->format('Y-m')])) }}"
      @class([
        'rounded-full border px-3 py-1 text-[12.5px] font-semibold',
        'border-brand bg-brand text-on-brand' => $selectedTeamId === null,
        'border-line bg-surface-muted text-content-secondary' => $selectedTeamId !== null,
      ])
    >
      {{ __('ratings::messages.table.all_teams') }}
    </a>
    @foreach ($ratingsData['teams'] as $team)
      <a
        href="{{ route('attendance.index', array_merge(request()->except('page'), ['month' => $period->format('Y-m'), 'team' => $team->id])) }}"
        @class([
          'rounded-full border px-3 py-1 text-[12.5px] font-semibold',
          'border-brand bg-brand text-on-brand' => $selectedTeamId === $team->id,
          'border-line bg-surface-muted text-content-secondary' => $selectedTeamId !== $team->id,
        ])
      >
        {{ $team->name }}
      </a>
    @endforeach
  </div>

  @if ($ratingsData['rows']->isEmpty())
    <p class="py-8 text-center text-[13.5px] text-content-muted">{{ __('ratings::messages.table.empty') }}</p>
  @else
    <x-ui::table>
      <x-slot:head>
        <x-ui::table.row>
          <x-ui::table.head>
            <a href="{{ route('attendance.index', array_merge(request()->except('page'), ['sort' => 'name', 'direction' => $nextDir('name')])) }}">
              {{ __('ratings::messages.table.player') }}
            </a>
          </x-ui::table.head>
          @foreach ($criteria as $criterion)
            <x-ui::table.head>{{ $criterion->name }}</x-ui::table.head>
          @endforeach
          <x-ui::table.head>
            <a href="{{ route('attendance.index', array_merge(request()->except('page'), ['sort' => 'average', 'direction' => $nextDir('average')])) }}">
              {{ __('ratings::messages.table.average') }}
            </a>
          </x-ui::table.head>
          <x-ui::table.head>{{ __('ratings::messages.table.note') }}</x-ui::table.head>
          <x-ui::table.head>{{ __('ratings::messages.table.status') }}</x-ui::table.head>
          <x-ui::table.head class="text-end"></x-ui::table.head>
        </x-ui::table.row>
      </x-slot:head>

      @foreach ($ratingsData['rows'] as $player)
        @php
          $rating = $ratingsData['ratingsByPlayer'][$player->id] ?? null;
          $scores = $rating !== null ? $rating->scores->pluck('score', 'criterion_id') : collect();
        @endphp
        <x-ui::table.row>
          <x-ui::table.cell>
            <p class="font-semibold text-content">{{ $player->name }}</p>
            <p class="text-[12px] text-content-muted">
              {{ $player->team?->name ?? '—' }} · {{ $player->team?->coach?->name ?? '—' }}
              @if ($rating !== null)
                · {{ Format::date($rating->updated_at, 'M j') }}
              @endif
            </p>
          </x-ui::table.cell>
          @foreach ($criteria as $criterion)
            <x-ui::table.cell>{{ $scores->get($criterion->id, '—') }}</x-ui::table.cell>
          @endforeach
          <x-ui::table.cell class="font-bold">{{ $rating !== null ? $rating->average : '—' }}</x-ui::table.cell>
          <x-ui::table.cell class="max-w-48 truncate text-[12.5px] text-content-muted">{{ $rating?->note ?? '—' }}</x-ui::table.cell>
          <x-ui::table.cell>
            @if ($rating === null)
              <x-ui::badge variant="neutral">{{ __('ratings::messages.statuses.not_rated') }}</x-ui::badge>
            @elseif ($rating->published_at !== null)
              <x-ui::badge variant="success">{{ __('ratings::messages.statuses.visible') }}</x-ui::badge>
            @else
              <x-ui::badge variant="warning">{{ __('ratings::messages.statuses.draft') }}</x-ui::badge>
            @endif
          </x-ui::table.cell>
          <x-ui::table.cell class="text-end">
            <div class="inline-flex items-center gap-2">
              @if ($rating !== null && $rating->published_at === null && ! $ratingSettings['publishImmediately'])
                <form method="POST" action="{{ route('ratings.publish', $rating) }}">
                  @csrf
                  <button type="submit" class="text-[12.5px] font-semibold text-pitch hover:underline">{{ __('ratings::messages.table.publish') }}</button>
                </form>
              @endif
              <a href="{{ route('ratings.edit', ['player' => $player, 'period' => $period->format('Y-m')]) }}" class="text-[12.5px] font-semibold text-brand hover:underline">
                {{ __('ratings::messages.table.rate_edit') }}
              </a>
            </div>
          </x-ui::table.cell>
        </x-ui::table.row>
      @endforeach
    </x-ui::table>

    <div class="mt-4">{{ $ratingsData['rows']->links() }}</div>
  @endif
</x-ui::card>
