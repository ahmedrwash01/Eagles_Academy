<x-ui::card :padded="false">
  <x-slot:header>
    <x-ui::section-title
      :title="__('billing::messages.ledger.title')"
      :subtitle="__('billing::messages.ledger.total_paid', ['amount' => $totalPaid])"
    />
  </x-slot:header>

  @if (($activeFreeze ?? null) !== null)
    <div class="border-b border-sky-200 bg-sky-50 px-6 py-3 text-xs text-sky-900">
      {{ __('billing::messages.freeze.frozen_until', ['date' => $activeFreeze->ends_on->format('Y-m-d'), 'reason' => __($activeFreeze->reason->labelKey())]) }}
    </div>
  @endif

  @if ($entries === [])
    <p class="px-6 py-8 text-center text-[13.5px] text-content-muted">
      {{ __('billing::messages.ledger.empty') }}
    </p>
  @else
    <div class="divide-y divide-divider">
      @foreach ($entries as $entry)
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3">
          <div class="min-w-0 space-y-0.5">
            <p class="truncate text-[13.5px] font-semibold text-content">{{ $entry['title'] }}</p>
            <p class="text-[12px] text-content-muted">
              {{ $entry['dateLabel'] }}
              @if ($entry['methodLabel'])
                · {{ $entry['methodLabel'] }}
              @endif
            </p>
          </div>

          <div class="flex items-center gap-2.5">
            <span class="text-[13.5px] font-bold text-content tabular-nums">{{ $entry['amountLabel'] }}</span>
            <x-ui::badge :variant="$entry['badgeVariant']">
              {{ $entry['statusLabel'] }}
            </x-ui::badge>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</x-ui::card>
