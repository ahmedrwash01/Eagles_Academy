<x-layout::app :title="__('players::messages.edit_title', ['name' => $player->name])">
  <x-ui::page-header :title="__('players::messages.edit_title', ['name' => $player->name])">
    <x-slot:breadcrumb>
      <a href="{{ route('players.index') }}" class="hover:text-content">{{ __('players::messages.title') }}</a>
      <span class="mx-1">/</span>
      <a href="{{ route('players.show', $player) }}" class="hover:text-content">{{ $player->name }}</a>
      <span class="mx-1">/</span>
      <span>{{ __('players::messages.edit_title', ['name' => $player->name]) }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  @include('players::partials.form', [
    'action' => route('players.update', $player),
    'method' => 'PUT',
    'player' => $player,
    'teams' => $teams,
    'kitSizes' => $kitSizes,
    'positions' => $positions,
    'certificateRequired' => $certificateRequired,
  ])
</x-layout::app>
