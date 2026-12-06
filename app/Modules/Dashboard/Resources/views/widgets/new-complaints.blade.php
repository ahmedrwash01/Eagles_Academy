<x-ui::card>
  <div class="flex items-start justify-between gap-3">
    <div class="space-y-1">
      <p class="text-[13px] font-semibold text-content-muted">{{ __('dashboard::messages.alerts.complaints_title') }}</p>
      @if ($count > 0)
        <p class="font-heading text-[22px] font-extrabold text-content">
          {{ __('dashboard::messages.alerts.complaints_count', ['count' => $count]) }}
        </p>
        @if ($latestAgo)
          <p class="text-[12.5px] text-content-muted">
            {{ __('dashboard::messages.alerts.complaints_latest', ['ago' => $latestAgo]) }}
          </p>
        @endif
      @else
        <p class="text-[13.5px] text-content-muted">{{ __('dashboard::messages.alerts.complaints_empty') }}</p>
      @endif
    </div>

    <div class="flex size-10 shrink-0 items-center justify-center rounded-control border border-brand-border bg-brand-soft text-brand">
      <x-lucide-message-square-text class="size-5" />
    </div>
  </div>
</x-ui::card>
