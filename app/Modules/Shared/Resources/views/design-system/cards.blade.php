<section class="space-y-4">
  <x-ui::section-title :title="__('shared::design_system.sections.cards')" />

  <div class="grid gap-4 md:grid-cols-2">
    <x-ui::stat-card
      variant="light"
      :label="__('shared::design_system.samples.stat_players')"
      value="248"
      :note="__('shared::design_system.samples.stat_note')"
      icon="users"
    />

    <x-ui::stat-card
      variant="dark"
      :label="__('shared::design_system.samples.stat_revenue')"
      value="145,200"
      :note="__('shared::design_system.samples.stat_note')"
      icon="wallet"
    />
  </div>

  <x-ui::card>
    <x-slot:header>
      <h3 class="font-heading text-[19px] font-extrabold">{{ __('shared::design_system.samples.card_title') }}</h3>
      <p class="text-[13px] text-content-muted">{{ __('shared::design_system.samples.card_subtitle') }}</p>
    </x-slot:header>

    <p class="text-[14.5px] text-content-secondary">
      {{ __('shared::design_system.samples.body_text') }}
    </p>

    <x-slot:footer>
      <div class="flex justify-end gap-2">
        <x-ui::button variant="outline" size="sm">{{ __('shared::ui.cancel') }}</x-ui::button>
        <x-ui::button variant="primary" size="sm">{{ __('shared::ui.confirm') }}</x-ui::button>
      </div>
    </x-slot:footer>
  </x-ui::card>
</section>
