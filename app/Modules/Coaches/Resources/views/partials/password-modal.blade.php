@if (session('generated_password'))
  <div
    x-data="{ open: true, copied: false }"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
  >
    <div class="w-full max-w-md rounded-card border border-line bg-surface ea-shadow-popover overflow-hidden">
      <div class="flex items-center justify-between border-b border-divider px-6 py-4">
        <h3 class="font-heading text-[18px] font-extrabold text-content">{{ __('coaches::messages.modals.password_title') }}</h3>
        <x-ui::icon-button variant="ghost" size="sm" :label="__('shared::ui.close')" x-on:click="open = false">
          <x-lucide-x class="size-4" />
        </x-ui::icon-button>
      </div>

      <div class="space-y-4 p-6 text-[14px]">
        <p class="text-content-muted">{{ __('coaches::messages.modals.password_hint') }}</p>

        @if (session('generated_username'))
          <div class="rounded-control border border-line bg-surface-muted px-3 py-2">
            <span class="text-[12px] text-content-muted">{{ __('coaches::messages.modals.username_label') }}:</span>
            <span class="ms-1 font-mono font-semibold text-content" dir="ltr">{{ session('generated_username') }}</span>
          </div>
        @endif

        <div class="flex items-center justify-between gap-2 rounded-control border border-brand-border bg-brand-soft px-4 py-3">
          <code class="font-mono text-[16px] font-bold text-brand-deep" dir="ltr">{{ session('generated_password') }}</code>
          <button
            type="button"
            x-on:click="navigator.clipboard?.writeText('{{ session('generated_password') }}'); copied = true"
            class="rounded-control border border-brand-border bg-surface px-3 py-1 text-[12.5px] font-semibold text-brand"
          >
            <span x-show="!copied">{{ __('coaches::messages.modals.copy') }}</span>
            <span x-show="copied" x-cloak>{{ __('coaches::messages.modals.copied') }}</span>
          </button>
        </div>
      </div>

      <div class="flex justify-end border-t border-divider bg-surface-muted/40 px-6 py-3">
        <x-ui::button type="button" variant="primary" x-on:click="open = false">
          {{ __('shared::ui.close') }}
        </x-ui::button>
      </div>
    </div>
  </div>
@endif
