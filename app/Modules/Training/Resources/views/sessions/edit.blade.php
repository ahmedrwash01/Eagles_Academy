<x-layout::app :title="__('training::messages.sessions.edit_title')">
  <x-ui::page-header :title="__('training::messages.sessions.edit_title')">
    <x-slot:breadcrumb>
      <a href="{{ route('schedule.index', ['week' => $session->starts_at->toDateString()]) }}" class="hover:text-content">{{ __('training::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ __('training::messages.sessions.edit_title') }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  @include('training::schedule.partials.conflict-errors')

  <form method="POST" action="{{ route('schedule.sessions.update', $session) }}" class="space-y-6">
    @csrf
    @method('PUT')
    @include('training::sessions.partials.form', ['session' => $session])

    <div class="flex justify-end gap-2.5">
      <x-ui::button tag="a" :href="route('schedule.index', ['week' => $session->starts_at->toDateString()])" variant="secondary">{{ __('shared::ui.cancel') }}</x-ui::button>
      <x-ui::button type="submit" variant="primary">{{ __('shared::ui.save') }}</x-ui::button>
    </div>
  </form>

  <x-ui::card class="mt-8 border-brand-border bg-brand-soft/20">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h3 class="font-heading text-[16px] font-extrabold text-brand-deep">{{ __('training::messages.sessions.cancel_title') }}</h3>
        <p class="mt-1 text-[13.5px] text-content-muted">{{ __('training::messages.sessions.danger_description') }}</p>
      </div>

      <x-ui::modal name="cancel-session" :title="__('training::messages.sessions.cancel_title')">
        <x-slot:trigger>
          <x-ui::button type="button" variant="danger">{{ __('training::messages.sessions.cancel_button') }}</x-ui::button>
        </x-slot:trigger>

        <p>{{ __('training::messages.sessions.cancel_confirm') }}</p>

        <x-slot:footer>
          <x-ui::button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'cancel-session')">{{ __('shared::ui.cancel') }}</x-ui::button>
          <form method="POST" action="{{ route('schedule.sessions.cancel', $session) }}">
            @csrf
            <x-ui::button type="submit" variant="danger">{{ __('training::messages.sessions.cancel_button') }}</x-ui::button>
          </form>
        </x-slot:footer>
      </x-ui::modal>
    </div>
  </x-ui::card>
</x-layout::app>
