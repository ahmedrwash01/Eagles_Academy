<x-ui::card>
  <div class="flex items-start justify-between gap-3">
    <div class="space-y-1">
      <p class="text-[13px] font-semibold text-content-muted">{{ __('dashboard::messages.alerts.kits_title') }}</p>
      @if ($count > 0)
        <p class="font-heading text-[22px] font-extrabold text-content">
          {{ __('dashboard::messages.alerts.kits_count', ['count' => $count]) }}
        </p>
        @if ($sizesText !== '')
          <p class="text-[12.5px] text-content-muted">
            {{ __('dashboard::messages.alerts.kits_sizes', ['sizes' => $sizesText]) }}
          </p>
        @endif
        <a
          href="{{ route('players.index', ['status' => 'kit_pending']) }}"
          class="inline-flex items-center gap-1 pt-1 text-[12.5px] font-semibold text-brand hover:underline"
        >
          <span>{{ __('dashboard::messages.alerts.kits_link') }}</span>
          <x-lucide-chevron-right class="size-3.5 rtl-flip" />
        </a>
      @else
        <p class="text-[13.5px] text-content-muted">{{ __('dashboard::messages.alerts.kits_empty') }}</p>
      @endif
    </div>

    <div class="flex size-10 shrink-0 items-center justify-center rounded-control border border-warning/25 bg-warning/10 text-warning">
      <x-lucide-shopping-bag class="size-5" />
    </div>
  </div>
</x-ui::card>
