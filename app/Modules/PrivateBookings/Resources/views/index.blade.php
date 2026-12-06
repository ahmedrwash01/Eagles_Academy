<x-layout::app :title="__('private-bookings::messages.title')">
  <x-ui::page-header
    :title="__('private-bookings::messages.title')"
    :subtitle="__('private-bookings::messages.subtitle')"
  >
    <x-slot:actions>
      @if ($canOpenSchedule)
        <x-ui::button tag="a" :href="route('schedule.index')" variant="secondary">
          <x-lucide-calendar class="size-4" />
          <span>{{ __('private-bookings::messages.pitch_schedule') }}</span>
        </x-ui::button>
      @endif

      <x-ui::button tag="a" :href="route('private-bookings.create')" variant="primary">
        <x-lucide-plus class="size-4" />
        <span>{{ __('private-bookings::messages.new_booking') }}</span>
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @if (session('status'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
      {{ session('status') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      <ul class="list-disc ps-5 space-y-1">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @include('private-bookings::partials.stat-tiles', ['stats' => $stats])

  <div class="mt-6 grid grid-cols-1 gap-6 {{ $selectedBooking ? 'lg:grid-cols-12' : '' }}">
    <div class="{{ $selectedBooking ? 'lg:col-span-7' : '' }}">
      @include('private-bookings::partials.bookings-list', [
          'bookings' => $bookings,
          'counts' => $counts,
          'statusFilter' => $statusFilter,
          'selectedBooking' => $selectedBooking,
      ])
    </div>

    @if ($selectedBooking)
      <div class="lg:col-span-5">
        @include('private-bookings::partials.assign-panel', [
            'booking' => $selectedBooking,
            'coaches' => $coaches,
            'suggestedSlots' => $suggestedSlots,
            'pitches' => $pitches,
            'selectedCoachId' => $selectedCoachId,
        ])
      </div>
    @endif
  </div>

  <div class="mt-8">
    @include('private-bookings::partials.active-packages', ['activePackages' => $activePackages])
  </div>
</x-layout::app>
