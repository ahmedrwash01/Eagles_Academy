<section class="space-y-4">
  <x-ui::section-title :title="__('shared::design_system.sections.buttons')" />

  <x-ui::card>
    <div class="flex flex-wrap items-center gap-3">
      <x-ui::button variant="primary">{{ __('shared::design_system.samples.primary') }}</x-ui::button>
      <x-ui::button variant="dark">{{ __('shared::design_system.samples.dark') }}</x-ui::button>
      <x-ui::button variant="outline">{{ __('shared::design_system.samples.outline') }}</x-ui::button>
      <x-ui::button variant="danger-outline">{{ __('shared::design_system.samples.danger_outline') }}</x-ui::button>
      <x-ui::button variant="ghost">{{ __('shared::design_system.samples.ghost') }}</x-ui::button>
      <x-ui::icon-button variant="outline" label="Settings">
        <x-lucide-settings class="size-4.5" />
      </x-ui::icon-button>
      <x-ui::icon-button variant="primary" label="Add">
        <x-lucide-bell class="size-4.5" />
      </x-ui::icon-button>
    </div>
  </x-ui::card>

  <x-ui::section-title :title="__('shared::design_system.sections.badges')" class="pt-2" />

  <x-ui::card>
    <div class="flex flex-wrap items-center gap-2.5">
      <x-ui::badge variant="neutral">{{ __('shared::design_system.samples.neutral') }}</x-ui::badge>
      <x-ui::badge variant="dark">{{ __('shared::design_system.samples.dark') }}</x-ui::badge>
      <x-ui::badge variant="red">{{ __('shared::design_system.samples.red') }}</x-ui::badge>
      <x-ui::badge variant="soft-red">{{ __('shared::design_system.samples.soft_red') }}</x-ui::badge>
      <x-ui::badge variant="success">{{ __('shared::design_system.samples.success') }}</x-ui::badge>
      <x-ui::badge variant="warning">{{ __('shared::design_system.samples.warning') }}</x-ui::badge>
      <x-ui::avatar initials="خ ع" size="sm" />
      <x-ui::avatar initials="KA" size="md" />
      <x-ui::avatar initials="EA" size="lg" tone="ink" />
    </div>
  </x-ui::card>
</section>
