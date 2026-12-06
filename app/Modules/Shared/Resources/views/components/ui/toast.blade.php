@php
  $initial = [];
  if (session('success')) {
    $initial[] = ['type' => 'success', 'message' => session('success')];
  }
  if (session('error')) {
    $initial[] = ['type' => 'error', 'message' => session('error')];
  }
@endphp

<div
  x-data
  x-init="@js($initial).forEach((t) => $store.toast.push(t))"
  aria-live="polite"
  class="pointer-events-none fixed bottom-5 end-5 z-50 flex w-full max-w-sm flex-col gap-2 px-4 sm:px-0"
>
  <template x-for="item in $store.toast.items" :key="item.id">
    <div
      class="pointer-events-auto flex items-start gap-3 rounded-control border border-line bg-surface p-3.5 ea-shadow-popover"
      :class="item.type === 'error' ? 'border-brand-border' : 'border-line'"
    >
      <span
        class="mt-0.5 size-2.5 shrink-0 rounded-full"
        :class="item.type === 'error' ? 'bg-brand' : 'bg-pitch'"
      ></span>
      <p class="min-w-0 flex-1 text-[13.5px] font-medium text-content" x-text="item.message"></p>
      <button
        type="button"
        x-on:click="$store.toast.dismiss(item.id)"
        class="text-content-muted hover:text-content cursor-pointer"
        aria-label="{{ __('shared::ui.close') }}"
      >
        <x-lucide-x class="size-4" />
      </button>
    </div>
  </template>
</div>
