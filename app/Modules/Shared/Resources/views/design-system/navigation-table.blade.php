<section class="space-y-4">
  <x-ui::section-title :title="__('shared::design_system.sections.navigation')" />

  <x-ui::card>
    <div class="flex flex-col gap-4">
      <div>
        <x-ui::segmented
          active="all"
          :items="[
            'all' => __('shared::design_system.samples.tab_all'),
            'active' => __('shared::design_system.samples.tab_active'),
            'pending' => __('shared::design_system.samples.tab_pending'),
          ]"
        />
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <x-ui::pill-filter active :count="221">{{ __('shared::design_system.samples.tab_all') }}</x-ui::pill-filter>
        <x-ui::pill-filter :count="184">{{ __('shared::design_system.samples.tab_active') }}</x-ui::pill-filter>
        <x-ui::pill-filter :count="37">{{ __('shared::design_system.samples.tab_pending') }}</x-ui::pill-filter>
      </div>
    </div>
  </x-ui::card>

  <x-ui::section-title :title="__('shared::design_system.sections.table')" class="pt-2" />

  <x-ui::table>
    <x-slot:head>
      <x-ui::table.row>
        <x-ui::table.head>{{ __('shared::design_system.samples.col_name') }}</x-ui::table.head>
        <x-ui::table.head>{{ __('shared::design_system.samples.col_group') }}</x-ui::table.head>
        <x-ui::table.head>{{ __('shared::design_system.samples.col_status') }}</x-ui::table.head>
        <x-ui::table.head>{{ __('shared::design_system.samples.col_date') }}</x-ui::table.head>
      </x-ui::table.row>
    </x-slot:head>

    <x-ui::table.row>
      <x-ui::table.cell class="font-semibold">{{ __('shared::design_system.samples.row_1_name') }}</x-ui::table.cell>
      <x-ui::table.cell>{{ __('shared::design_system.samples.row_1_group') }}</x-ui::table.cell>
      <x-ui::table.cell><x-ui::badge variant="success">{{ __('shared::design_system.samples.success') }}</x-ui::badge></x-ui::table.cell>
      <x-ui::table.cell class="text-content-muted">2026-11-28</x-ui::table.cell>
    </x-ui::table.row>

    <x-ui::table.row>
      <x-ui::table.cell class="font-semibold">{{ __('shared::design_system.samples.row_2_name') }}</x-ui::table.cell>
      <x-ui::table.cell>{{ __('shared::design_system.samples.row_2_group') }}</x-ui::table.cell>
      <x-ui::table.cell><x-ui::badge variant="warning">{{ __('shared::design_system.samples.warning') }}</x-ui::badge></x-ui::table.cell>
      <x-ui::table.cell class="text-content-muted">2026-11-27</x-ui::table.cell>
    </x-ui::table.row>
  </x-ui::table>

  <x-ui::pagination :paginator="$paginator" />
</section>
