<section class="space-y-4">
  <x-ui::section-title :title="__('shared::design_system.sections.typography')" />

  <x-ui::card>
    <div class="space-y-3">
      <p class="font-heading text-[30px] font-extrabold">{{ __('shared::design_system.samples.heading_xl') }}</p>
      <p class="font-heading text-[26px] font-extrabold">{{ __('shared::design_system.samples.heading_lg') }}</p>
      <p class="font-heading text-[22px] font-extrabold">{{ __('shared::design_system.samples.heading_md') }}</p>
      <p class="font-heading text-[19px] font-extrabold">{{ __('shared::design_system.samples.heading_sm') }}</p>
      <p class="text-[14.5px] text-content-secondary">{{ __('shared::design_system.samples.body_text') }}</p>
    </div>
  </x-ui::card>

  <x-ui::section-title :title="__('shared::design_system.sections.colors')" class="pt-2" />

  <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
    <div class="rounded-control border border-line bg-surface p-3">
      <div class="h-10 rounded-lg bg-brand"></div>
      <p class="mt-2 text-[12px] font-semibold">brand</p>
    </div>
    <div class="rounded-control border border-line bg-surface p-3">
      <div class="h-10 rounded-lg bg-ink"></div>
      <p class="mt-2 text-[12px] font-semibold">ink</p>
    </div>
    <div class="rounded-control border border-line bg-surface p-3">
      <div class="h-10 rounded-lg border border-line bg-background"></div>
      <p class="mt-2 text-[12px] font-semibold">background</p>
    </div>
    <div class="rounded-control border border-line bg-surface p-3">
      <div class="h-10 rounded-lg bg-pitch"></div>
      <p class="mt-2 text-[12px] font-semibold">pitch</p>
    </div>
    <div class="rounded-control border border-line bg-surface p-3">
      <div class="h-10 rounded-lg bg-info"></div>
      <p class="mt-2 text-[12px] font-semibold">info</p>
    </div>
    <div class="rounded-control border border-line bg-surface p-3">
      <div class="h-10 rounded-lg bg-warning"></div>
      <p class="mt-2 text-[12px] font-semibold">warning</p>
    </div>
  </div>
</section>
