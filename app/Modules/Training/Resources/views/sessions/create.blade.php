<x-layout::app :title="__('training::messages.sessions.create_title')">
  <x-ui::page-header :title="__('training::messages.sessions.create_title')">
    <x-slot:breadcrumb>
      <a href="{{ route('schedule.index') }}" class="hover:text-content">{{ __('training::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ __('training::messages.sessions.create_title') }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  @include('training::schedule.partials.entry-type-tabs', ['active' => 'session', 'date' => $prefillDate])
  @include('training::schedule.partials.conflict-errors')

  <form method="POST" action="{{ route('schedule.sessions.store') }}" class="space-y-6">
    @csrf
    @include('training::sessions.partials.form')

    <div class="flex justify-end gap-2.5">
      <x-ui::button tag="a" :href="route('schedule.index')" variant="secondary">{{ __('shared::ui.cancel') }}</x-ui::button>
      <x-ui::button type="submit" variant="primary">{{ __('shared::ui.save') }}</x-ui::button>
    </div>
  </form>
</x-layout::app>
