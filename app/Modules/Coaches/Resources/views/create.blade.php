<x-layout::app :title="__('coaches::messages.create_title')">
  <x-ui::page-header :title="__('coaches::messages.create_title')">
    <x-slot:breadcrumb>
      <a href="{{ route('coaches.index') }}" class="hover:text-content">{{ __('coaches::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ __('coaches::messages.add_coach') }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  <form method="POST" action="{{ route('coaches.store') }}" class="space-y-6">
    @csrf
    @include('coaches::partials.coach-form')

    <div class="flex items-center justify-end gap-2.5">
      <x-ui::button tag="a" :href="route('coaches.index')" variant="secondary">
        {{ __('shared::ui.cancel') }}
      </x-ui::button>
      <x-ui::button type="submit" variant="primary">
        {{ __('shared::ui.save') }}
      </x-ui::button>
    </div>
  </form>
</x-layout::app>
