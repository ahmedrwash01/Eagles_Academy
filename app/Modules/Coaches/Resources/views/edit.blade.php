<x-layout::app :title="__('coaches::messages.edit_title', ['name' => $coach->name])">
  <x-ui::page-header :title="__('coaches::messages.edit_title', ['name' => $coach->name])">
    <x-slot:breadcrumb>
      <a href="{{ route('coaches.index') }}" class="hover:text-content">{{ __('coaches::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ $coach->name }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  <form method="POST" action="{{ route('coaches.update', $coach) }}" class="space-y-6">
    @csrf
    @method('PUT')
    @include('coaches::partials.coach-form', ['coach' => $coach])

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
        <h3 class="font-heading text-[16px] font-extrabold text-brand-deep">{{ __('coaches::messages.sections.danger_zone') }}</h3>
        <p class="mt-1 text-[13.5px] text-content-muted">{{ __('coaches::messages.sections.danger_description') }}</p>
      </div>

      <x-ui::modal name="remove-coach" :title="__('coaches::messages.modals.remove_title')">
        <x-slot:trigger>
          <x-ui::button type="button" variant="danger">{{ __('coaches::messages.modals.remove_button') }}</x-ui::button>
        </x-slot:trigger>

        <p>{{ __('coaches::messages.modals.remove_confirm') }}</p>

        <x-slot:footer>
          <x-ui::button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'remove-coach')">
            {{ __('shared::ui.cancel') }}
          </x-ui::button>
          <form method="POST" action="{{ route('coaches.destroy', $coach) }}">
            @csrf
            @method('DELETE')
            <x-ui::button type="submit" variant="danger">{{ __('coaches::messages.modals.remove_button') }}</x-ui::button>
          </form>
        </x-slot:footer>
      </x-ui::modal>
    </div>
  </x-ui::card>
</x-layout::app>
