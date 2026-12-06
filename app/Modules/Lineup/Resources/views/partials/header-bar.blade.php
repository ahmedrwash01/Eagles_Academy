@use('App\Modules\Shared\Support\Format')
@use('App\Modules\Training\Enums\LineupStatus')
@props(['fixture', 'upcomingFixtures'])

@php
  $subtitle = __('lineup::messages.subtitle', [
    'team' => $fixture->team->name,
    'opponent' => $fixture->opponentLabel(),
    'date' => Format::date($fixture->kickoff_at, 'l j F'),
    'time' => $fixture->kickoff_at->format('H:i'),
    'competition' => $fixture->competition?->name ?? __('lineup::messages.no_competition'),
  ]);
@endphp

<x-ui::page-header :title="__('lineup::messages.title')" :subtitle="$subtitle">
  <x-slot:actions>
    @if ($upcomingFixtures->isNotEmpty())
      <select
        onchange="if (this.value) window.location.href = this.value"
        class="rounded-control border border-line bg-surface px-3 py-2 text-[13.5px] font-medium text-content"
      >
        @foreach ($upcomingFixtures as $item)
          <option value="{{ route('lineup.show', $item) }}" @selected($item->id === $fixture->id)>
            {{ $item->team->name }} × {{ $item->opponentLabel() }}
            ({{ $item->kickoff_at->format('m/d') }} · {{ __("lineup::messages.statuses.{$item->lineup_status->value}") }})
          </option>
        @endforeach
      </select>
    @endif
  </x-slot:actions>
</x-ui::page-header>

@if ($fixture->lineup_updated_at !== null && $fixture->lineupUpdater !== null)
  <p class="mb-4 text-[12.5px] text-content-muted">
    {{ __('lineup::messages.last_edited', [
      'name' => $fixture->lineupUpdater->name,
      'via' => __("lineup::messages.via.{$fixture->lineup_updated_via}"),
      'ago' => $fixture->lineup_updated_at->locale(app()->getLocale())->diffForHumans(),
    ]) }}
  </p>
@endif
