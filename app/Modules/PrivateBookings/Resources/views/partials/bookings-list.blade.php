@use('App\Modules\PrivateBookings\Enums\BookingStatus')
@use('App\Modules\PrivateBookings\Support\BookingRules')
@use('App\Modules\Shared\Support\WhatsAppLink')

<div class="rounded-2xl border border-line bg-surface">
  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-divider px-5 py-4">
    <h2 class="text-base font-semibold text-content">{{ __('private-bookings::messages.list.title') }}</h2>

    <div class="flex flex-wrap gap-2">
      @foreach (['all', 'pending', 'confirmed', 'cancelled'] as $tab)
        @php
          $active = $statusFilter === $tab;
          $href = $tab === 'all' ? route('private-bookings.index') : route('private-bookings.index', ['status' => $tab]);
        @endphp
        <a
          href="{{ $href }}"
          class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition {{ $active ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary hover:bg-surface-muted' }}"
        >
          <span>{{ __("private-bookings::messages.filters.{$tab}") }}</span>
          <span class="{{ $active ? 'text-on-strong/75' : 'text-content-muted' }}">{{ $counts[$tab] ?? 0 }}</span>
        </a>
      @endforeach
    </div>
  </div>

  @if ($bookings->isEmpty())
    <div class="p-8 text-center text-sm text-content-muted">
      {{ __('private-bookings::messages.list.empty') }}
    </div>
  @else
    <div class="divide-y divide-divider">
      @foreach ($bookings as $booking)
        @php
          $isSelected = $selectedBooking && $selectedBooking->id === $booking->id;
          $unscheduled = $booking->status === BookingStatus::Confirmed ? BookingRules::unscheduled($booking) : 0;
          $guardianPhone = $booking->player->guardian?->phone;
          $wa = filled($guardianPhone) ? WhatsAppLink::url((string) $guardianPhone) : null;
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 {{ $isSelected ? 'bg-surface-muted' : '' }}">
          <div class="min-w-0 flex-1 space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <a href="{{ route('players.show', $booking->player_id) }}" class="font-semibold text-content hover:underline">
                {{ $booking->player->name }}
              </a>
              <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $booking->status === BookingStatus::Pending ? 'bg-amber-100 text-amber-800' : ($booking->status === BookingStatus::Confirmed ? 'bg-emerald-100 text-emerald-800' : 'bg-surface-muted text-content-muted') }}">
                {{ __($booking->status->labelKey()) }}
              </span>
              @if ($unscheduled > 0)
                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700">
                  {{ __('private-bookings::messages.list.unscheduled_badge', ['count' => $unscheduled]) }}
                </span>
              @endif
            </div>

            <div class="text-xs text-content-muted">
              {{ __('private-bookings::messages.package_line', ['location' => __($booking->location->labelKey()), 'count' => $booking->sessions_total]) }}
              · {{ __($booking->focus->labelKey()) }}
              · {{ __($booking->source->labelKey()) }}
            </div>

            <div class="text-xs text-content-muted">
              @if ($booking->coach)
                {{ __('private-bookings::messages.list.assigned_coach', ['name' => $booking->coach->name]) }}
              @elseif ($booking->preferredCoach)
                {{ __('private-bookings::messages.list.preferred_coach', ['name' => $booking->preferredCoach->name]) }}
              @endif
            </div>
          </div>

          <div class="flex items-center gap-2">
            @if ($wa)
              <a href="{{ $wa }}" target="_blank" rel="noopener" class="rounded-lg border border-line px-2.5 py-1.5 text-xs font-medium text-content-secondary hover:bg-surface-muted">
                {{ __('private-bookings::messages.list.whatsapp') }}
              </a>
            @endif

            @php
              $ctaKey = $booking->status === BookingStatus::Pending
                  ? 'assign_cta'
                  : ($unscheduled > 0 ? 'add_sessions_cta' : 'view_cta');
            @endphp
            <a
              href="{{ route('private-bookings.index', array_filter(['status' => $statusFilter !== 'all' ? $statusFilter : null, 'booking' => $booking->id])) }}"
              class="rounded-lg px-3 py-1.5 text-xs font-medium {{ $booking->status === BookingStatus::Pending ? 'bg-strong text-on-strong hover:bg-strong' : 'border border-line text-content-secondary hover:bg-surface-muted' }}"
            >
              {{ __("private-bookings::messages.list.{$ctaKey}") }}
            </a>
          </div>
        </div>
      @endforeach
    </div>

    @if ($bookings->hasPages())
      <div class="border-t border-divider px-5 py-3">
        {{ $bookings->links() }}
      </div>
    @endif
  @endif
</div>
