<x-layout::app :title="$player->name">
  <x-ui::page-header :title="$player->name">
    <x-slot:breadcrumb>
      <a href="{{ route('players.index') }}" class="hover:text-content">{{ __('players::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ $player->name }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  <div class="space-y-6">
    @include('players::partials.profile-header', [
      'player' => $player,
      'billing' => $billing,
    ])

    @if (! empty($slots['top']))
      <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @foreach ($slots['top'] as $section)
          @include($section['view'], $section['data'])
        @endforeach
      </section>
    @endif

    @if (! empty($slots['bottom']))
      @php $bottomCount = count($slots['bottom']); @endphp
      <section @class([
        'grid grid-cols-1 gap-6',
        'lg:grid-cols-2' => $bottomCount > 1,
      ])>
        @foreach ($slots['bottom'] as $section)
          @include($section['view'], $section['data'])
        @endforeach
      </section>
    @endif
  </div>

  @include('players::partials.profile-modals', ['player' => $player])
</x-layout::app>
