@props([
  'name' => 'modal',
  'title' => null,
  'maxWidth' => 'max-w-lg',
])

<div
  x-data="{ open: false }"
  x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
  x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
  x-on:keydown.escape.window="open = false"
  {{ $attributes }}
>
  @isset($trigger)
    <div x-on:click="open = true">
      {{ $trigger }}
    </div>
  @endisset

  <div
    x-show="open"
    x-cloak
    x-transition.opacity
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    x-on:click.self="open = false"
  >
    <div
      x-show="open"
      x-transition.scale.95
      class="w-full {{ $maxWidth }} rounded-card border border-line bg-surface ea-shadow-popover overflow-hidden"
    >
      @if ($title)
        <div class="flex items-center justify-between gap-4 border-b border-divider px-6 py-4">
          <h3 class="font-heading text-[19px] font-extrabold text-content">{{ $title }}</h3>
          <x-ui::icon-button variant="ghost" size="sm" label="{{ __('shared::ui.close') }}" x-on:click="open = false">
            <x-lucide-x class="size-4" />
          </x-ui::icon-button>
        </div>
      @endif

      <div class="p-6 text-[14.5px] text-content-secondary">
        {{ $slot }}
      </div>

      @isset($footer)
        <div class="flex items-center justify-end gap-2 border-t border-divider bg-surface-muted/40 px-6 py-4">
          {{ $footer }}
        </div>
      @endisset
    </div>
  </div>
</div>
