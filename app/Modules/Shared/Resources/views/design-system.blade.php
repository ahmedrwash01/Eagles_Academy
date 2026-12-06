<x-layout::app :title="__('shared::design_system.title')">
  <x-ui::page-header
    :title="__('shared::design_system.title')"
    :subtitle="__('shared::design_system.subtitle')"
  />

  <div class="space-y-10">
    @include('shared::design-system.typography-colors')
    @include('shared::design-system.buttons-badges')
    @include('shared::design-system.cards')
    @include('shared::design-system.forms')
    @include('shared::design-system.navigation-table', ['paginator' => $paginator])
    @include('shared::design-system.feedback')
  </div>
</x-layout::app>
