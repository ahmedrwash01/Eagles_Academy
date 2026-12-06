<x-layout::app :title="__('dashboard::messages.home.title')">
  <x-ui::page-header
    :title="$greeting"
    :subtitle="$branchName ? $dateLabel . ' · ' . $branchName : $dateLabel"
  >
    <x-slot:actions>
      @if ($canAccessPlayers)
        <form method="GET" action="{{ route('players.index') }}" class="w-full sm:w-72">
          <x-ui::input
            name="search"
            type="search"
            :placeholder="__('dashboard::messages.header.search_placeholder')"
          />
        </form>
      @endif

      @if ($canAccessFinance)
        <x-ui::button :href="route('finance.index').'#expense-form'" variant="outline">
          {{ __('dashboard::messages.header.register_expense') }}
        </x-ui::button>
      @endif

      @if ($canAccessPlayers)
        <x-ui::button :href="route('players.create')" variant="primary">
          {{ __('dashboard::messages.header.add_player') }}
        </x-ui::button>
      @endif
    </x-slot:actions>
  </x-ui::page-header>

  @php
    $hasAnyWidget = collect($slots)->flatten(1)->isNotEmpty();
  @endphp

  @if (! $hasAnyWidget)
    <x-ui::empty-state
      icon="layout-dashboard"
      :title="__('dashboard::messages.home.empty_title')"
      :description="__('dashboard::messages.home.empty_description')"
    />
  @else
    <div class="space-y-6">
      @if (! empty($slots['stats']))
        <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
          @foreach ($slots['stats'] as $widget)
            @include($widget['view'], $widget['data'])
          @endforeach
        </section>
      @endif

      @if (! empty($slots['primary']))
        @php $primaryCount = count($slots['primary']); @endphp
        <section @class([
          'grid grid-cols-1 gap-6',
          'xl:grid-cols-12' => $primaryCount > 1,
        ])>
          @foreach ($slots['primary'] as $widget)
            <div @class([
              'xl:col-span-7' => $primaryCount > 1 && $widget['key'] === 'revenue-chart',
              'xl:col-span-5' => $primaryCount > 1 && $widget['key'] === 'today-sessions',
            ])>
              @include($widget['view'], $widget['data'])
            </div>
          @endforeach
        </section>
      @endif

      @if (! empty($slots['secondary']))
        <section @class([
          'grid grid-cols-1 gap-6',
          'xl:grid-cols-2' => count($slots['secondary']) > 1,
        ])>
          @foreach ($slots['secondary'] as $widget)
            @include($widget['view'], $widget['data'])
          @endforeach
        </section>
      @endif

      @if (! empty($slots['alerts']))
        <section @class([
          'grid grid-cols-1 gap-4',
          'md:grid-cols-3' => count($slots['alerts']) >= 3,
          'md:grid-cols-2' => count($slots['alerts']) === 2,
        ])>
          @foreach ($slots['alerts'] as $widget)
            @include($widget['view'], $widget['data'])
          @endforeach
        </section>
      @endif
    </div>
  @endif
</x-layout::app>
