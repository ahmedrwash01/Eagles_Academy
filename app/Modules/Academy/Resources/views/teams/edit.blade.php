<x-layout::app :title="__('academy::messages.teams.edit_title', ['name' => $team->name])">
  <x-ui::page-header :title="__('academy::messages.teams.edit_title', ['name' => $team->name])">
    <x-slot:breadcrumb>
      <a href="{{ route('coaches.index') }}" class="hover:text-content">{{ __('coaches::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ $team->name }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  <form method="POST" action="{{ route('teams.update', $team) }}" class="space-y-6">
    @csrf
    @method('PUT')
    @include('academy::teams.partials.team-form', ['team' => $team])

    <div class="flex items-center justify-end gap-2.5">
      <x-ui::button tag="a" :href="route('coaches.index')" variant="secondary">
        {{ __('shared::ui.cancel') }}
      </x-ui::button>
      <x-ui::button type="submit" variant="primary">
        {{ __('shared::ui.save') }}
      </x-ui::button>
    </div>
  </form>

  <x-ui::card class="mt-8 border-brand-border bg-brand-soft/20">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h3 class="font-heading text-[16px] font-extrabold text-brand-deep">{{ __('academy::messages.teams.danger_zone') }}</h3>
        <p class="mt-1 text-[13.5px] text-content-muted">{{ __('academy::messages.teams.danger_description') }}</p>
      </div>

      <x-ui::modal name="delete-team" :title="__('academy::messages.teams.delete_title')">
        <x-slot:trigger>
          <x-ui::button type="button" variant="danger">{{ __('academy::messages.teams.delete_button') }}</x-ui::button>
        </x-slot:trigger>

        <p>{{ __('academy::messages.teams.delete_confirm') }}</p>

        <x-slot:footer>
          <x-ui::button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'delete-team')">
            {{ __('shared::ui.cancel') }}
          </x-ui::button>
          <form method="POST" action="{{ route('teams.destroy', $team) }}">
            @csrf
            @method('DELETE')
            <x-ui::button type="submit" variant="danger">{{ __('academy::messages.teams.delete_button') }}</x-ui::button>
          </form>
        </x-slot:footer>
      </x-ui::modal>
    </div>
  </x-ui::card>

  @include('academy::teams.partials.competition-modal')
</x-layout::app>
