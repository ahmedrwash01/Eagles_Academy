@use('App\Modules\Players\Enums\PlayerStatus')
@use('App\Modules\Players\Enums\SuspensionSource')
<x-ui::card :padded="false">
  <x-slot:header>
    <x-ui::section-title :title="__('dashboard::messages.late.title')">
      <x-slot:actions>
        <div class="flex items-center gap-2.5">
          @if ($totalLate > 0)
            <x-ui::badge variant="soft-red">
              {{ __('dashboard::messages.late.total_badge', ['count' => $totalLate]) }}
            </x-ui::badge>
          @endif
          <a href="{{ route('subscriptions.index') }}" class="inline-flex items-center gap-1 text-[13px] font-semibold text-brand hover:underline">
            <span>{{ __('dashboard::messages.late.view_all') }}</span>
            <x-lucide-chevron-right class="size-4 rtl-flip" />
          </a>
        </div>
      </x-slot:actions>
    </x-ui::section-title>
  </x-slot:header>

  @if ($items->isEmpty())
    <p class="px-6 py-10 text-center text-[13.5px] text-content-muted">
      {{ __('dashboard::messages.late.empty') }}
    </p>
  @else
    <div class="divide-y divide-divider">
      @foreach ($items as $row)
        @php $subscription = $row['subscription']; @endphp
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3.5">
          <div class="min-w-0 space-y-0.5">
            <p class="truncate text-[14px] font-semibold text-content">
              {{ $subscription->player->name }}
            </p>
            <p class="text-[12.5px] text-content-muted">
              <span class="text-brand font-semibold">{{ __('dashboard::messages.late.days_late', ['days' => $row['daysLate']]) }}</span>
              @if ($subscription->player->status === PlayerStatus::Suspended && $subscription->player->suspension_source === SuspensionSource::Billing)
                · <span class="text-rose-600">{{ __('dashboard::messages.late.suspended_automatically') }}</span>
              @endif
              · <span class="tabular-nums">{{ $row['amountFormatted'] }}</span>
            </p>
          </div>

          <form method="POST" action="{{ route('subscriptions.remind', $subscription) }}">
            @csrf
            <x-ui::button
              type="submit"
              variant="outline"
              size="sm"
              :disabled="$row['cooldownActive']"
            >
              {{ $row['cooldownActive'] ? __('dashboard::messages.late.reminded') : __('dashboard::messages.late.send_reminder') }}
            </x-ui::button>
          </form>
        </div>
      @endforeach
    </div>
  @endif
</x-ui::card>
