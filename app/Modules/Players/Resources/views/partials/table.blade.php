@use('App\Modules\Players\Queries\TeamTrainingDays')
@use('App\Modules\Players\Support\PlayerAge')
@use('App\Modules\Players\Support\PlayerPresenter')
@use('App\Modules\Shared\Support\Format')

@php
  $sortLink = function (string $column) use ($filters): string {
    $nextDir = ($filters->sort === $column && $filters->direction === 'asc') ? 'desc' : 'asc';
    return route('players.index', array_merge(request()->except('page'), ['sort' => $column, 'direction' => $nextDir]));
  };
@endphp

<x-ui::table>
  <x-slot:head>
    <x-ui::table.row>
      <x-ui::table.head>
        <a href="{{ $sortLink('name') }}" class="inline-flex items-center gap-1 hover:text-content">
          <span>{{ __('players::messages.columns.player') }}</span>
        </a>
      </x-ui::table.head>
      <x-ui::table.head>
        <a href="{{ $sortLink('age') }}" class="inline-flex items-center gap-1 hover:text-content">
          <span>{{ __('players::messages.columns.age') }}</span>
        </a>
      </x-ui::table.head>
      <x-ui::table.head>{{ __('players::messages.columns.team') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('players::messages.columns.coach') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('players::messages.columns.training_days') }}</x-ui::table.head>
      <x-ui::table.head>
        <a href="{{ $sortLink('joined_at') }}" class="inline-flex items-center gap-1 hover:text-content">
          <span>{{ __('players::messages.columns.joined_since') }}</span>
        </a>
      </x-ui::table.head>
      <x-ui::table.head>{{ __('players::messages.columns.kit') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('players::messages.columns.subscription') }}</x-ui::table.head>
      <x-ui::table.head>{{ __('players::messages.columns.account') }}</x-ui::table.head>
      <x-ui::table.head></x-ui::table.head>
    </x-ui::table.row>
  </x-slot:head>

  @foreach ($players as $player)
    @php
      $age = PlayerAge::years($player->birth_date);
      $kitReceived = PlayerPresenter::isKitReceived($player);
      $training = $player->team_id ? ($trainingByTeam[$player->team_id] ?? null) : null;
      $billing = $billingByPlayer[$player->id] ?? null;
      $initials = mb_strtoupper(mb_substr(trim($player->name), 0, 2));
    @endphp

    <x-ui::table.row>
      <x-ui::table.cell>
        <div class="flex items-center gap-3">
          <x-ui::avatar :initials="$initials" size="sm" />
          <div class="min-w-0">
            <p class="truncate font-semibold text-content">{{ $player->name }}</p>
            <p class="truncate text-[12px] text-content-muted">{{ PlayerPresenter::jerseyAndPosition($player) }}</p>
          </div>
        </div>
      </x-ui::table.cell>

      <x-ui::table.cell>
        <p class="font-medium text-content">{{ PlayerAge::label($age) }}</p>
        <p class="text-[12px] text-content-muted">{{ __('players::messages.born_year', ['year' => $player->birth_date->format('Y')]) }}</p>
      </x-ui::table.cell>

      <x-ui::table.cell>{{ $player->team?->name ?? '—' }}</x-ui::table.cell>
      <x-ui::table.cell>{{ $player->team?->coach?->name ?? '—' }}</x-ui::table.cell>
      <x-ui::table.cell class="text-[12.5px] text-content-secondary">{{ TeamTrainingDays::format($training) }}</x-ui::table.cell>
      <x-ui::table.cell class="text-content-muted">{{ $player->joined_at ? Format::date($player->joined_at, 'M Y') : '—' }}</x-ui::table.cell>

      <x-ui::table.cell>
        <x-ui::badge :variant="$kitReceived ? 'success' : 'soft-red'">
          {{ $kitReceived ? __('players::messages.kit.received') : __('players::messages.kit.not_received') }}
        </x-ui::badge>
      </x-ui::table.cell>

      <x-ui::table.cell>
        <x-players::subscription-badge :billing="$billing" />
      </x-ui::table.cell>

      <x-ui::table.cell>
        <x-players::status-badge :status="$player->status" />
      </x-ui::table.cell>

      <x-ui::table.cell class="text-end">
        <a href="{{ route('players.show', $player) }}" class="inline-flex items-center gap-1 text-[13px] font-semibold text-brand hover:underline whitespace-nowrap">
          <span>{{ __('players::messages.profile_link') }}</span>
          <x-lucide-chevron-right class="size-4 rtl-flip" />
        </a>
      </x-ui::table.cell>
    </x-ui::table.row>
  @endforeach
</x-ui::table>
