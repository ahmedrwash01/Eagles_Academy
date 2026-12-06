<x-layout::app :title="__('attendance::messages.title')">
  <x-ui::page-header
    :title="__('attendance::messages.title')"
    :subtitle="__('attendance::messages.subtitle')"
  >
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('attendance.export', ['month' => $period->format('Y-m')])" variant="secondary">
        <x-lucide-download class="size-4" />
        <span>{{ __('attendance::messages.export_excel') }}</span>
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @include('attendance::partials.stat-tiles', [
    'attendanceSummary' => $attendanceSummary,
    'ratingProgress' => $ratingProgress,
  ])

  <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <div class="xl:col-span-7">
      @include('attendance::partials.week-list', [
        'weekData' => $weekData,
        'selectedKey' => $panel !== null ? $panel['ref']->key() : null,
      ])
    </div>

    <div class="xl:col-span-5">
      @include('attendance::partials.attendance-panel', ['panel' => $panel])
    </div>
  </div>

  <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-12">
    <div class="xl:col-span-7">
      @include('ratings::partials.coach-progress', [
        'ratingProgress' => $ratingProgress,
        'period' => $period,
      ])
    </div>

    <div class="xl:col-span-5">
      @include('ratings::partials.criteria-panel', [
        'criteria' => $allCriteria,
        'ratingSettings' => $ratingSettings,
      ])
    </div>
  </div>

  @include('ratings::partials.ratings-table', [
    'ratingsData' => $ratingsData,
    'period' => $period,
    'prevMonth' => $prevMonth,
    'nextMonth' => $nextMonth,
    'selectedTeamId' => $selectedTeamId,
    'sort' => $sort,
    'direction' => $direction,
    'ratingSettings' => $ratingSettings,
  ])
</x-layout::app>
