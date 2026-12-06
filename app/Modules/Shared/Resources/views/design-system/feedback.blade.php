<section class="space-y-4">
  <x-ui::section-title :title="__('shared::design_system.sections.feedback')" />

  <div class="grid gap-3 md:grid-cols-2">
    <x-ui::alert variant="info">{{ __('shared::design_system.samples.alert_info') }}</x-ui::alert>
    <x-ui::alert variant="warning">{{ __('shared::design_system.samples.alert_warning') }}</x-ui::alert>
    <x-ui::alert variant="success">{{ __('shared::design_system.samples.alert_success') }}</x-ui::alert>
    <x-ui::alert variant="danger">{{ __('shared::design_system.samples.alert_danger') }}</x-ui::alert>
  </div>

  <x-ui::card>
    <div class="space-y-5">
      <x-ui::progress-bar :value="78" variant="brand" :label="__('shared::design_system.samples.progress_label')" />

      <div x-data class="flex flex-wrap items-center gap-3">
        <x-ui::modal name="ds-demo-modal" :title="__('shared::design_system.samples.modal_title')">
          <x-slot:trigger>
            <x-ui::button variant="dark">{{ __('shared::design_system.samples.open_modal') }}</x-ui::button>
          </x-slot:trigger>

          <p>{{ __('shared::design_system.samples.modal_body') }}</p>

          <x-slot:footer>
            <x-ui::button variant="outline" x-on:click="$dispatch('close-modal', 'ds-demo-modal')">{{ __('shared::ui.cancel') }}</x-ui::button>
            <x-ui::button variant="primary" x-on:click="$dispatch('close-modal', 'ds-demo-modal')">{{ __('shared::ui.confirm') }}</x-ui::button>
          </x-slot:footer>
        </x-ui::modal>

        <x-ui::dropdown align="start">
          <x-slot:trigger>
            <x-ui::button variant="outline">
              <span>{{ __('shared::design_system.samples.open_dropdown') }}</span>
              <x-lucide-chevron-down class="size-4" />
            </x-ui::button>
          </x-slot:trigger>

          <button type="button" class="block w-full rounded-lg px-3 py-2 text-start text-[13.5px] hover:bg-surface-muted">
            {{ __('shared::design_system.samples.tab_active') }}
          </button>
          <button type="button" class="block w-full rounded-lg px-3 py-2 text-start text-[13.5px] hover:bg-surface-muted">
            {{ __('shared::design_system.samples.tab_pending') }}
          </button>
        </x-ui::dropdown>

        <x-ui::button
          variant="outline"
          x-on:click="$store.toast.push({ type: 'success', message: @js(__('shared::design_system.samples.toast_success_msg')) })"
        >
          {{ __('shared::design_system.samples.trigger_toast_success') }}
        </x-ui::button>

        <x-ui::button
          variant="danger-outline"
          x-on:click="$store.toast.push({ type: 'error', message: @js(__('shared::design_system.samples.toast_error_msg')) })"
        >
          {{ __('shared::design_system.samples.trigger_toast_error') }}
        </x-ui::button>
      </div>
    </div>
  </x-ui::card>

  <x-ui::empty-state
    :title="__('shared::design_system.samples.empty_title')"
    :description="__('shared::design_system.samples.empty_desc')"
  />
</section>
