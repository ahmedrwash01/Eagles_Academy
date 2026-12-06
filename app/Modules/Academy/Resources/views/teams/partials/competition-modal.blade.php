<div
  x-data="competitionModal('{{ route('competitions.store') }}')"
  x-on:open-competition-modal.window="open = true"
  x-on:keydown.escape.window="open = false"
  x-show="open"
  x-cloak
  role="dialog"
  aria-modal="true"
  class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
  x-on:click.self="open = false"
>
  <div class="w-full max-w-md rounded-card border border-line bg-surface ea-shadow-popover overflow-hidden">
    <div class="flex items-center justify-between border-b border-divider px-6 py-4">
      <h3 class="font-heading text-[18px] font-extrabold text-content">{{ __('academy::messages.competitions.modal_title') }}</h3>
      <x-ui::icon-button variant="ghost" size="sm" :label="__('shared::ui.close')" x-on:click="open = false">
        <x-lucide-x class="size-4" />
      </x-ui::icon-button>
    </div>

    <div class="space-y-4 p-6">
      <p x-show="error" x-text="error" class="text-[13px] font-medium text-brand"></p>

      <x-ui::field :label="__('academy::messages.competitions.name_ar')" name="comp_name_ar" required>
        <x-ui::input name="comp_name_ar" x-model="nameAr" />
      </x-ui::field>

      <x-ui::field :label="__('academy::messages.competitions.name_en')" name="comp_name_en" required>
        <x-ui::input name="comp_name_en" dir="ltr" x-model="nameEn" />
      </x-ui::field>
    </div>

    <div class="flex justify-end gap-2 border-t border-divider bg-surface-muted/40 px-6 py-3">
      <x-ui::button type="button" variant="secondary" x-on:click="open = false">{{ __('shared::ui.cancel') }}</x-ui::button>
      <x-ui::button type="button" variant="primary" x-on:click="submit()" ::disabled="saving">
        {{ __('academy::messages.competitions.save') }}
      </x-ui::button>
    </div>
  </div>
</div>
