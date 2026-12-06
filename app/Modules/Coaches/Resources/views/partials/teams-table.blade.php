@props(['teams'])

<x-ui::table>
  <x-slot:head>
    <x-ui::table.row>
      <x-ui::table.head>{{ __('academy::messages.teams.columns.team') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('academy::messages.teams.columns.ages') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('academy::messages.teams.columns.coach') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('academy::messages.teams.columns.players') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('academy::messages.teams.columns.training_days') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('academy::messages.teams.columns.pitch') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('academy::messages.teams.columns.competitions') }}</x-ui::table.head>
      <x-ui::table.head class="text-end">{{ __('academy::messages.teams.columns.actions') }}</x-ui::table.head>
    </x-ui::table.row>
  </x-slot:head>

  @foreach ($teams as $row)
    @php($team = $row['team'])
    <x-ui::table.row>
      <x-ui::table.cell class="font-semibold text-content">{{ $team->name }}</x-ui::table.cell>
      <x-ui::table.cell>{{ $row['ageRange'] }}</x-ui::table.cell>
      <x-ui::table.cell>{{ $team->coach?->name ?? '—' }}</x-ui::table.cell>
      <x-ui::table.cell>
        <a href="{{ route('players.index', ['team' => $team->id]) }}" class="font-semibold text-brand hover:underline">
          {{ $row['playersCount'] }}
        </a>
      </x-ui::table.cell>
      <x-ui::table.cell>{{ $row['trainingDays'] }}</x-ui::table.cell>
      <x-ui::table.cell>{{ $row['pitchName'] }}</x-ui::table.cell>
      <x-ui::table.cell>{{ $row['competitionsLabel'] }}</x-ui::table.cell>
      <x-ui::table.cell class="text-end">
        <a href="{{ route('teams.edit', $team) }}" class="text-[13px] font-semibold text-brand hover:underline">
          {{ __('academy::messages.teams.edit_link') }}
        </a>
      </x-ui::table.cell>
    </x-ui::table.row>
  @endforeach
</x-ui::table>
