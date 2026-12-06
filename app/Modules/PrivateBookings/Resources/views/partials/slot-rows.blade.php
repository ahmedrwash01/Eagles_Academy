@use('App\Modules\PrivateBookings\Enums\PrivateLocation')

<div class="space-y-2">
  <div class="flex items-center justify-between">
    <span class="text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.panel.suggested_slots') }}</span>
    @if ($booking->location === PrivateLocation::Outside)
      <span class="text-xs text-content-muted">{{ __('private-bookings::messages.panel.outside_pitch') }}</span>
    @endif
  </div>

  <div class="space-y-2 max-h-64 overflow-y-auto pe-1">
    @foreach ($suggestedSlots as $index => $slot)
      <div class="grid grid-cols-1 gap-2 rounded-xl border border-line p-2.5 sm:grid-cols-3">
        <div>
          <label class="block text-[11px] text-content-muted">{{ __('private-bookings::messages.panel.slot_date') }}</label>
          <input
            type="date"
            name="slots[{{ $index }}][date]"
            value="{{ old("slots.{$index}.date", $slot->startsAt->format('Y-m-d')) }}"
            required
            class="mt-1 w-full rounded-lg border border-line px-2 py-1 text-xs"
          >
        </div>

        <div>
          <label class="block text-[11px] text-content-muted">{{ __('private-bookings::messages.panel.slot_time') }}</label>
          <input
            type="time"
            name="slots[{{ $index }}][start_time]"
            value="{{ old("slots.{$index}.start_time", $slot->startsAt->format('H:i')) }}"
            required
            class="mt-1 w-full rounded-lg border border-line px-2 py-1 text-xs"
          >
        </div>

        <div>
          <label class="block text-[11px] text-content-muted">{{ __('private-bookings::messages.panel.slot_pitch') }}</label>
          @if ($booking->location === PrivateLocation::InPitch)
            <select
              name="slots[{{ $index }}][pitch_id]"
              required
              class="mt-1 w-full rounded-lg border border-line px-2 py-1 text-xs"
            >
              @foreach ($pitches as $pitch)
                <option value="{{ $pitch->id }}" @selected((int) old("slots.{$index}.pitch_id", $slot->pitchId) === $pitch->id)>
                  {{ $pitch->name }}
                </option>
              @endforeach
            </select>
          @else
            <input type="hidden" name="slots[{{ $index }}][pitch_id]" value="">
            <div class="mt-2 text-xs text-content-hint">—</div>
          @endif
        </div>
      </div>
    @endforeach
  </div>
</div>
