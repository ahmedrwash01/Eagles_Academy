<div class="rounded-2xl border border-line bg-surface">
  <div class="border-b border-divider px-5 py-4">
    <h2 class="text-base font-semibold text-content">{{ __('private-bookings::messages.packages.title') }}</h2>
  </div>

  @if ($activePackages->isEmpty())
    <div class="p-8 text-center text-sm text-content-muted">
      {{ __('private-bookings::messages.packages.empty') }}
    </div>
  @else
    <div class="overflow-x-auto">
      <table class="w-full text-start text-sm">
        <thead class="border-b border-divider bg-surface-muted text-xs text-content-muted">
          <tr>
            <th class="px-5 py-3 font-medium text-start">{{ __('private-bookings::messages.packages.player') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('private-bookings::messages.packages.package') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('private-bookings::messages.packages.coach') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('private-bookings::messages.packages.progress') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('private-bookings::messages.packages.next_session') }}</th>
            <th class="px-5 py-3 font-medium text-end">{{ __('private-bookings::messages.packages.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-divider">
          @foreach ($activePackages as $row)
            @php
              $booking = $row['booking'];
            @endphp
            <tr>
              <td class="px-5 py-3.5 font-medium text-content">
                <a href="{{ route('players.show', $booking->player_id) }}" class="hover:underline">
                  {{ $booking->player->name }}
                </a>
              </td>
              <td class="px-5 py-3.5 text-content-muted">
                {{ __('private-bookings::messages.package_line', ['location' => __($booking->location->labelKey()), 'count' => $booking->sessions_total]) }}
              </td>
              <td class="px-5 py-3.5 text-content-muted">
                {{ $booking->coach->name ?? '—' }}
              </td>
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-2">
                  <div class="h-2 w-24 overflow-hidden rounded-full bg-surface-muted">
                    <div class="h-full rounded-full bg-strong" style="width: {{ $row['percent'] }}%"></div>
                  </div>
                  <span class="text-xs font-medium text-content-secondary">
                    {{ __('private-bookings::messages.packages.consumed_of', ['consumed' => $row['consumed'], 'total' => $booking->sessions_total]) }}
                  </span>
                </div>
                @if ($row['unscheduled'] > 0)
                  <div class="mt-0.5 text-[11px] text-rose-600">
                    {{ __('private-bookings::messages.packages.unscheduled_hint', ['count' => $row['unscheduled']]) }}
                  </div>
                @endif
              </td>
              <td class="px-5 py-3.5 text-xs text-content-muted">
                {{ $row['nextSession'] ? $row['nextSession']->starts_at->format('Y-m-d H:i') : __('private-bookings::messages.packages.no_upcoming') }}
              </td>
              <td class="px-5 py-3.5 text-end">
                <a href="{{ route('private-bookings.index', ['booking' => $booking->id]) }}" class="rounded-lg border border-line px-2.5 py-1 text-xs font-medium text-content-secondary hover:bg-surface-muted">
                  {{ $row['unscheduled'] > 0 ? __('private-bookings::messages.list.add_sessions_cta') : __('private-bookings::messages.list.view_cta') }}
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
