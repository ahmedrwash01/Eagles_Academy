<x-layout::app :title="__('training::messages.pitches.edit_title', ['name' => $pitch->name])">
  <x-ui::page-header :title="__('training::messages.pitches.edit_title', ['name' => $pitch->name])">
    <x-slot:breadcrumb>
      <a href="{{ route('schedule.index') }}" class="hover:text-content">{{ __('training::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ $pitch->name }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  <form method="POST" action="{{ route('pitches.update', $pitch) }}" class="space-y-6">
    @csrf
    @method('PUT')
    @include('training::pitches.partials.form', ['pitch' => $pitch])

    <div class="flex justify-end gap-2.5">
      <x-ui::button tag="a" :href="route('schedule.index')" variant="secondary">{{ __('shared::ui.cancel') }}</x-ui::button>
      <x-ui::button type="submit" variant="primary">{{ __('shared::ui.save') }}</x-ui::button>
    </div>
  </form>

  <x-ui::card class="mt-8 border-brand-border bg-brand-soft/20">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h3 class="font-heading text-[16px] font-extrabold text-brand-deep">{{ __('training::messages.pitches.danger_zone') }}</h3>
        <p class="mt-1 text-[13.5px] text-content-muted">{{ __('training::messages.pitches.danger_description') }}</p>
      </div>

      <x-ui::modal name="delete-pitch" :title="__('training::messages.pitches.delete_title')">
        <x-slot:trigger>
          <x-ui::button type="button" variant="danger">{{ __('training::messages.pitches.delete_button') }}</x-ui::button>
        </x-slot:trigger>

        <p>{{ __('training::messages.pitches.delete_confirm') }}</p>

        <x-slot:footer>
          <x-ui::button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'delete-pitch')">{{ __('shared::ui.cancel') }}</x-ui::button>
          <form method="POST" action="{{ route('pitches.destroy', $pitch) }}">
            @csrf
            @method('DELETE')
            <x-ui::button type="submit" variant="danger">{{ __('training::messages.pitches.delete_button') }}</x-ui::button>
          </form>
        </x-slot:footer>
      </x-ui::modal>
    </div>
  </x-ui::card>
</x-layout::app>
