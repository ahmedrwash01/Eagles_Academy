<x-layout::app :title="__('lineup::messages.title')">
  <x-ui::page-header :title="__('lineup::messages.title')" />

  <x-ui::empty-state
    icon="trophy"
    :title="__('lineup::messages.empty_title')"
    :description="__('lineup::messages.empty_description')"
  >
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('schedule.matches.create')" variant="primary">
        {{ __('lineup::messages.add_match_link') }}
      </x-ui::button>
    </x-slot:actions>
  </x-ui::empty-state>
</x-layout::app>
