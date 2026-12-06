<form method="POST" action="{{ route('offers.update') }}" class="rounded-2xl border border-line bg-surface p-6 space-y-5">
  @csrf
  @method('PUT')

  <div>
    <h2 class="text-base font-semibold text-content">{{ __('billing::messages.offers.title') }}</h2>
    <p class="mt-0.5 text-xs text-content-muted">{{ __('billing::messages.offers.note') }}</p>
  </div>

  <div class="space-y-3 rounded-xl border border-divider p-4">
    <div class="flex items-center justify-between">
      <span class="text-sm font-semibold text-content">{{ __('billing::messages.offers.academy_group') }}</span>
      <label class="inline-flex items-center gap-2 text-xs text-content-muted">
        <input type="checkbox" name="academy_active" value="1" @checked($plans->contains('is_active', true))>
        <span>{{ __('billing::messages.offers.shown_in_app') }}</span>
      </label>
    </div>

    @foreach ($plans as $plan)
      <div class="flex items-center justify-between gap-3">
        <div>
          <span class="text-xs font-medium text-content-secondary">{{ $plan->name }}</span>
          @if ($plan->duration_months === 3 && $quarterlySaving > 0)
            <span class="ms-2 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
              {{ __('billing::messages.offers.saves', ['amount' => number_format($quarterlySaving, 0)]) }}
            </span>
          @endif
        </div>
        <input type="number" step="0.01" min="1" name="plans[{{ $plan->id }}][price]" value="{{ old("plans.{$plan->id}.price", $plan->price) }}" class="w-28 rounded-lg border border-line px-2.5 py-1.5 text-xs text-end tabular-nums">
      </div>
    @endforeach

    <div class="grid grid-cols-1 gap-2 pt-2">
      <label class="text-xs font-medium text-content-muted">{{ __('billing::messages.offers.features_ar') }}</label>
      <input type="text" name="features_ar" value="{{ old('features_ar', $featuresAr) }}" class="w-full rounded-lg border border-line px-3 py-1.5 text-xs">
      <label class="text-xs font-medium text-content-muted">{{ __('billing::messages.offers.features_en') }}</label>
      <input type="text" name="features_en" value="{{ old('features_en', $featuresEn) }}" class="w-full rounded-lg border border-line px-3 py-1.5 text-xs">
    </div>
  </div>

  @foreach ([
      ['label' => __('billing::messages.offers.in_pitch_group'), 'name' => 'in_pitch_active', 'items' => $inPitchPackages],
      ['label' => __('billing::messages.offers.outside_group'), 'name' => 'outside_active', 'items' => $outsidePackages],
  ] as $group)
    <div class="space-y-3 rounded-xl border border-divider p-4">
      <div class="flex items-center justify-between">
        <span class="text-sm font-semibold text-content">{{ $group['label'] }}</span>
        <label class="inline-flex items-center gap-2 text-xs text-content-muted">
          <input type="checkbox" name="{{ $group['name'] }}" value="1" @checked($group['items']->contains('is_active', true))>
          <span>{{ __('billing::messages.offers.shown_in_app') }}</span>
        </label>
      </div>
      @foreach ($group['items'] as $pkg)
        <div class="flex items-center justify-between gap-3">
          <span class="text-xs font-medium text-content-secondary">{{ __('billing::messages.offers.sessions', ['count' => $pkg->sessions_count]) }}</span>
          <input type="number" step="0.01" min="1" name="packages[{{ $pkg->id }}][price]" value="{{ old("packages.{$pkg->id}.price", $pkg->price) }}" class="w-28 rounded-lg border border-line px-2.5 py-1.5 text-xs text-end tabular-nums">
        </div>
      @endforeach
    </div>
  @endforeach

  <div class="flex justify-end">
    <x-ui::button type="submit" variant="primary">{{ __('billing::messages.offers.save') }}</x-ui::button>
  </div>
</form>
