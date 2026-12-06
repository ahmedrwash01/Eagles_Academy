@use('App\Modules\PrivateBookings\Enums\BookingStatus')
@use('App\Modules\PrivateBookings\Support\BookingRules')

@php
  $isPending = $booking->status === BookingStatus::Pending;
  $unscheduled = BookingRules::unscheduled($booking);
  $canScheduleMore = $isPending || ($booking->status === BookingStatus::Confirmed && $unscheduled > 0);
@endphp

<div class="rounded-2xl border border-line bg-surface p-5 space-y-5">
  <div class="flex items-start justify-between gap-3 border-b border-divider pb-4">
    <div>
      <h2 class="text-base font-semibold text-content">
        @if ($isPending)
          {{ __('private-bookings::messages.panel.assign_title') }}
        @elseif ($canScheduleMore)
          {{ __('private-bookings::messages.panel.add_sessions_title') }}
        @else
          {{ __('private-bookings::messages.panel.details_title') }}
        @endif
      </h2>
      <p class="mt-0.5 text-xs text-content-muted">
        {{ $booking->player->name }} · {{ __('private-bookings::messages.package_line', ['location' => __($booking->location->labelKey()), 'count' => $booking->sessions_total]) }}
      </p>
    </div>

    <a href="{{ route('private-bookings.index', array_filter(['status' => request('status')])) }}" class="text-xs font-medium text-content-muted hover:text-content">
      {{ __('private-bookings::messages.panel.close') }}
    </a>
  </div>

  <div class="grid grid-cols-2 gap-3 rounded-xl bg-surface-muted p-3 text-xs">
    <div>
      <div class="text-content-muted">{{ __('private-bookings::messages.panel.focus') }}</div>
      <div class="mt-0.5 font-medium text-content">{{ __($booking->focus->labelKey()) }}</div>
    </div>
    <div>
      <div class="text-content-muted">{{ __('private-bookings::messages.panel.preferences') }}</div>
      <div class="mt-0.5 font-medium text-content">
        @if ($booking->preferred_days !== [])
          {{ collect($booking->preferred_days)->map(fn ($d) => __("private-bookings::messages.days.{$d}"))->implode('، ') }}
        @else
          —
        @endif
        @if ($booking->preferred_after_time)
          · {{ $booking->preferred_after_time }}
        @endif
      </div>
    </div>
    @if ($booking->preferred_notes)
      <div class="col-span-2">
        <div class="text-content-muted">{{ __('private-bookings::messages.panel.notes') }}</div>
        <div class="mt-0.5 text-content">{{ $booking->preferred_notes }}</div>
      </div>
    @endif
  </div>

  @if ($canScheduleMore)
    <form method="POST" action="{{ route('private-bookings.confirm', $booking) }}" class="space-y-4">
      @csrf

      @if ($isPending)
        @include('private-bookings::partials.coach-cards', ['coaches' => $coaches, 'selectedCoachId' => $selectedCoachId])
      @else
        <input type="hidden" name="coach_id" value="{{ $booking->coach_id }}">
      @endif

      @include('private-bookings::partials.slot-rows', [
          'booking' => $booking,
          'suggestedSlots' => $suggestedSlots,
          'pitches' => $pitches,
      ])

      <button type="submit" class="w-full rounded-xl bg-strong px-4 py-2.5 text-sm font-medium text-on-strong hover:bg-strong">
        {{ $isPending ? __('private-bookings::messages.panel.confirm_submit') : __('private-bookings::messages.panel.add_sessions_submit') }}
      </button>
    </form>
  @endif

  @if ($booking->sessions->isNotEmpty())
    <div class="space-y-2 border-t border-divider pt-4">
      <div class="text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.panel.scheduled_sessions') }}</div>
      <div class="space-y-1.5">
        @foreach ($booking->sessions->sortBy('sequence') as $session)
          <div class="flex items-center justify-between rounded-lg border border-divider px-3 py-2 text-xs">
            <div>
              <span class="font-medium text-content">{{ __('private-bookings::messages.panel.sequence', ['seq' => $session->sequence ?? $loop->iteration]) }}</span>
              <span class="text-content-muted">· {{ $session->starts_at->format('Y-m-d H:i') }}</span>
            </div>
            <div class="text-content-muted">
              @if ($session->cancelled_at)
                <span class="text-rose-600">{{ __('private-bookings::messages.panel.cancelled_tag') }}</span>
              @else
                {{ $session->pitch->name ?? __('private-bookings::messages.locations.outside') }}
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </div>
  @endif

  @if ($booking->status !== BookingStatus::Cancelled)
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-divider pt-4">
      @if ($booking->status === BookingStatus::Confirmed)
        <a href="{{ route('private-bookings.coach.edit', $booking) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs font-medium text-content-secondary hover:bg-surface-muted">
          {{ __('private-bookings::messages.panel.change_coach') }}
        </a>
      @endif

      @include('private-bookings::partials.cancel-modal', ['booking' => $booking])
    </div>
  @endif
</div>
