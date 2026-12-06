<section class="space-y-4">
  <x-ui::section-title :title="__('shared::design_system.sections.forms')" />

  <x-ui::card>
    <div class="grid gap-5 md:grid-cols-2">
      <x-ui::field
        :label="__('shared::design_system.samples.field_label')"
        for="ds-name"
        :hint="__('shared::design_system.samples.field_hint')"
        required
      >
        <x-ui::input id="ds-name" :placeholder="__('shared::design_system.samples.field_placeholder')" />
      </x-ui::field>

      <x-ui::field
        :label="__('shared::design_system.samples.field_label')"
        for="ds-name-err"
        :error="__('shared::design_system.samples.field_error')"
      >
        <x-ui::input id="ds-name-err" :placeholder="__('shared::design_system.samples.field_placeholder')" invalid />
      </x-ui::field>

      <x-ui::field :label="__('shared::design_system.samples.select_label')" for="ds-select">
        <x-ui::select
          id="ds-select"
          :placeholder="__('shared::ui.select_placeholder')"
          :options="['u14' => __('shared::design_system.samples.row_1_group'), 'u16' => __('shared::design_system.samples.row_2_group')]"
        />
      </x-ui::field>

      <x-ui::field :label="__('shared::design_system.samples.textarea_label')" for="ds-notes">
        <x-ui::textarea id="ds-notes" rows="2" :placeholder="__('shared::design_system.samples.field_placeholder')" />
      </x-ui::field>

      <div class="flex flex-wrap items-center gap-6 md:col-span-2">
        <x-ui::checkbox :label="__('shared::design_system.samples.checkbox_label')" checked />
        <x-ui::toggle :label="__('shared::design_system.samples.toggle_label')" checked />
      </div>
    </div>
  </x-ui::card>
</section>
