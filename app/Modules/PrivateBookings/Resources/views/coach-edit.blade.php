<x-layout::app :title="__('private-bookings::messages.coach_edit.title')">
  <x-ui::page-header
    :title="__('private-bookings::messages.coach_edit.title')"
    :subtitle="__('private-bookings::messages.coach_edit.subtitle', ['player' => $booking->player->name])"
  >
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('private-bookings.index', ['booking' => $booking->id])" variant="secondary">
        {{ __('private-bookings::messages.coach_edit.back') }}
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      <ul class="list-disc ps-5 space-y-1">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('private-bookings.coach.update', $booking) }}" class="max-w-xl rounded-2xl border border-line bg-surface p-6 space-y-5">
    @csrf
    @method('PUT')

    <div class="text-xs font-medium text-content-muted">
      {{ __('private-bookings::messages.coach_edit.current_coach', ['name' => $booking->coach->name ?? '—']) }}
    </div>

    @include('private-bookings::partials.coach-cards', [
        'coaches' => $coaches,
        'selectedCoachId' => $booking->coach_id,
    ])

    <div class="flex justify-end">
      <x-ui::button type="submit" variant="primary">
        {{ __('private-bookings::messages.coach_edit.submit') }}
      </x-ui::button>
    </div>
  </form>
</x-layout::app>
