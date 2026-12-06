<x-layout::app :title="__('players::messages.title')">
  <x-ui::page-header
    :title="__('players::messages.title')"
    :subtitle="__('players::messages.subtitle', [
      'all' => \App\Modules\Shared\Support\Format::number($counts['all']),
      'active' => \App\Modules\Shared\Support\Format::number($counts['active']),
      'pending' => \App\Modules\Shared\Support\Format::number($counts['pending']),
    ])"
  >
    <x-slot:actions>
      <x-ui::button
        :href="route('players.export', request()->query())"
        variant="outline"
      >
        <x-lucide-download class="size-4" />
        <span>{{ __('players::messages.export_excel') }}</span>
      </x-ui::button>

      <x-ui::button :href="route('players.create')" variant="primary">
        <x-lucide-plus class="size-4" />
        <span>{{ __('players::messages.add_player') }}</span>
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  <div class="space-y-5">
    @include('players::partials.filters', [
      'filters' => $filters,
      'counts' => $counts,
      'teams' => $teams,
      'coaches' => $coaches,
      'ages' => $ages,
    ])

    @if ($players->isEmpty())
      <x-ui::empty-state
        icon="users"
        :title="__('players::messages.empty_title')"
        :description="__('players::messages.empty_description')"
      >
        <x-slot:actions>
          <x-ui::button :href="route('players.index')" variant="outline">
            {{ __('players::messages.reset_filters') }}
          </x-ui::button>
        </x-slot:actions>
      </x-ui::empty-state>
    @else
      @include('players::partials.table', [
        'players' => $players,
        'filters' => $filters,
        'trainingByTeam' => $trainingByTeam,
        'billingByPlayer' => $billingByPlayer,
      ])

      <x-ui::pagination :paginator="$players" />
    @endif
  </div>
</x-layout::app>
