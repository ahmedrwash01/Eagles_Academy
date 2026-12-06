<x-layout::app :title="__('billing::messages.title')">
  <x-ui::page-header
    :title="__('billing::messages.title')"
    :subtitle="__('billing::messages.subtitle')"
  >
    <x-slot:actions>
      @if ($canAccessPos ?? false)
        <x-ui::button tag="a" :href="route('pos.index')" variant="primary">
          <x-lucide-credit-card class="size-4" />
          <span>{{ __('pos::messages.record_from_pos') }}</span>
        </x-ui::button>
      @endif

      <form method="POST" action="{{ route('subscriptions.remind-all') }}">
        @csrf
        <x-ui::button type="submit" variant="secondary">
          <x-lucide-bell class="size-4" />
          <span>{{ __('billing::messages.remind_all') }}</span>
        </x-ui::button>
      </form>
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

  @include('billing::partials.stat-tiles', ['stats' => $stats])

  @if ($reviewPayment !== null)
    <div class="mt-6">
      @include('billing::partials.review-panel', [
          'reviewPayment' => $reviewPayment,
          'tab' => $tab,
          'rejectionReasons' => $rejectionReasons,
          'activateOnApproval' => $activateOnApproval,
      ])
    </div>
  @endif

  <div class="mt-6">
    @include('billing::partials.rows-table', [
        'rows' => $rows,
        'counts' => $counts,
        'tab' => $tab,
    ])
  </div>

  <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    @include('billing::partials.offers-panel', [
        'plans' => $plans,
        'inPitchPackages' => $inPitchPackages,
        'outsidePackages' => $outsidePackages,
        'quarterlySaving' => $quarterlySaving,
        'featuresAr' => $featuresAr,
        'featuresEn' => $featuresEn,
    ])

    @include('billing::partials.rules-panel', ['rules' => $rules])
  </div>
</x-layout::app>
