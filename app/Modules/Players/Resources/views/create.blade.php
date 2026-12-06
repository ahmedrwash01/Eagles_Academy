<x-layout::app :title="__('players::messages.create_title')">
  <x-ui::page-header :title="__('players::messages.create_title')">
    <x-slot:breadcrumb>
      <a href="{{ route('players.index') }}" class="hover:text-content">{{ __('players::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ __('players::messages.create_title') }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  @include('players::partials.form', [
    'action' => route('players.store'),
    'method' => 'POST',
    'player' => null,
    'teams' => $teams,
    'kitSizes' => $kitSizes,
    'positions' => $positions,
    'certificateRequired' => $certificateRequired,
  ])
</x-layout::app>
