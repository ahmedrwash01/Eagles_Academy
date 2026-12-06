<x-layout::app :title="__('training::messages.matches.edit_title')">
  <x-ui::page-header :title="__('training::messages.matches.edit_title')">
    <x-slot:breadcrumb>
      <a href="{{ route('schedule.index', ['week' => $fixture->kickoff_at->toDateString()]) }}" class="hover:text-content">{{ __('training::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ __('training::messages.matches.edit_title') }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  @include('training::schedule.partials.conflict-errors')

  <form method="POST" action="{{ route('schedule.matches.update', $fixture) }}" class="space-y-6">
    @csrf
    @method('PUT')
    @include('training::matches.partials.form', ['fixture' => $fixture])

    <div class="flex justify-end gap-2.5">
      <x-ui::button tag="a" :href="route('schedule.index', ['week' => $fixture->kickoff_at->toDateString()])" variant="secondary">{{ __('shared::ui.cancel') }}</x-ui::button>
      <x-ui::button type="submit" variant="primary">{{ __('shared::ui.save') }}</x-ui::button>
    </div>
  </form>

  <x-ui::card class="mt-8 border-brand-border bg-brand-soft/20">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h3 class="font-heading text-[16px] font-extrabold text-brand-deep">{{ __('training::messages.matches.cancel_title') }}</h3>
        <p class="mt-1 text-[13.5px] text-content-muted">{{ __('training::messages.matches.danger_description') }}</p>
      </div>

      <x-ui::modal name="cancel-match" :title="__('training::messages.matches.cancel_title')">
        <x-slot:trigger>
          <x-ui::button type="button" variant="danger">{{ __('training::messages.matches.cancel_button') }}</x-ui::button>
        </x-slot:trigger>

        <p>{{ __('training::messages.matches.cancel_confirm') }}</p>

        <x-slot:footer>
          <x-ui::button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'cancel-match')">{{ __('shared::ui.cancel') }}</x-ui::button>
          <form method="POST" action="{{ route('schedule.matches.cancel', $fixture) }}">
            @csrf
            <x-ui::button type="submit" variant="danger">{{ __('training::messages.matches.cancel_button') }}</x-ui::button>
          </form>
        </x-slot:footer>
      </x-ui::modal>
    </div>
  </x-ui::card>
</x-layout::app>
