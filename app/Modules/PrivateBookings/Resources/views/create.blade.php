<x-layout::app :title="__('private-bookings::messages.create.title')">
  <x-ui::page-header
    :title="__('private-bookings::messages.create.title')"
    :subtitle="__('private-bookings::messages.create.subtitle')"
  >
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('private-bookings.index')" variant="secondary">
        {{ __('private-bookings::messages.create.back') }}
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

  <form method="POST" action="{{ route('private-bookings.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-6 space-y-5">
    @csrf

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div>
        <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.player') }}</label>
        <select name="player_id" required class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm">
          @foreach ($players as $player)
            <option value="{{ $player->id }}" @selected((int) old('player_id') === $player->id)>{{ $player->name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.package') }}</label>
        <select name="package_id" required class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm">
          @foreach ($packages as $package)
            <option value="{{ $package->id }}" @selected((int) old('package_id') === $package->id)>
              {{ __('private-bookings::messages.package_line', ['location' => __($package->location->labelKey()), 'count' => $package->sessions_count]) }}
              — {{ number_format((float) $package->price, 0) }} {{ __('private-bookings::messages.stats.currency') }}
            </option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.focus') }}</label>
        <select name="focus" required class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm">
          @foreach ($focuses as $focus)
            <option value="{{ $focus->value }}" @selected(old('focus') === $focus->value)>{{ __($focus->labelKey()) }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.payment_method') }}</label>
        <select name="payment_method" required class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm">
          @foreach ($paymentMethods as $method)
            <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>{{ __($method->labelKey()) }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.preferred_coach') }}</label>
        <select name="preferred_coach_id" class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm">
          <option value="">{{ __('private-bookings::messages.create.no_preference') }}</option>
          @foreach ($coaches as $coach)
            <option value="{{ $coach->id }}" @selected((int) old('preferred_coach_id') === $coach->id)>{{ $coach->name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.preferred_after') }}</label>
        <input type="time" name="preferred_after_time" value="{{ old('preferred_after_time', '16:00') }}" class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm">
      </div>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.preferred_days') }}</label>
      <div class="mt-2 flex flex-wrap gap-2">
        @foreach (__('private-bookings::messages.days') as $dayNum => $dayLabel)
          <label class="inline-flex items-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-xs">
            <input type="checkbox" name="preferred_days[]" value="{{ $dayNum }}" @checked(in_array($dayNum, old('preferred_days', []), false))>
            <span>{{ $dayLabel }}</span>
          </label>
        @endforeach
      </div>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.create.notes') }}</label>
      <textarea name="preferred_notes" rows="2" class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm">{{ old('preferred_notes') }}</textarea>
    </div>

    <div class="flex justify-end">
      <x-ui::button type="submit" variant="primary">
        {{ __('private-bookings::messages.create.submit') }}
      </x-ui::button>
    </div>
  </form>
</x-layout::app>
