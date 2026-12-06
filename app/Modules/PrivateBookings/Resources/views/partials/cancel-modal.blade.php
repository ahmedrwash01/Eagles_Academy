<div x-data="{ open: false }">
  <button
    type="button"
    @click="open = true"
    class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50"
  >
    {{ __('private-bookings::messages.panel.cancel_booking') }}
  </button>

  <div
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
  >
    <div class="w-full max-w-md rounded-2xl bg-surface p-6 shadow-xl" @click.outside="open = false">
      <h3 class="text-base font-semibold text-content">{{ __('private-bookings::messages.cancel.title') }}</h3>
      <p class="mt-1 text-xs text-content-muted">{{ __('private-bookings::messages.cancel.description') }}</p>

      <form method="POST" action="{{ route('private-bookings.cancel', $booking) }}" class="mt-4 space-y-4">
        @csrf
        <div>
          <label class="block text-xs font-medium text-content-secondary">{{ __('private-bookings::messages.cancel.reason_label') }}</label>
          <textarea
            name="reason"
            rows="3"
            placeholder="{{ __('private-bookings::messages.cancel.reason_placeholder') }}"
            class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"
          ></textarea>
        </div>

        <div class="flex justify-end gap-2">
          <button type="button" @click="open = false" class="rounded-xl border border-line px-4 py-2 text-xs font-medium text-content-secondary hover:bg-surface-muted">
            {{ __('private-bookings::messages.cancel.keep') }}
          </button>
          <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-medium text-white hover:bg-rose-700">
            {{ __('private-bookings::messages.cancel.confirm') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
