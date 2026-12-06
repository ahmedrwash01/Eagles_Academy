<x-layout::app :title="__($page->labelKey())">
  <x-ui::page-header
    :title="__($page->labelKey())"
    :subtitle="__('dashboard::messages.placeholder.subtitle')"
  />

  <x-ui::empty-state
    :icon="$page->icon()"
    :title="__('dashboard::messages.placeholder.empty_title')"
    :description="__('dashboard::messages.placeholder.empty_description')"
  />
</x-layout::app>
