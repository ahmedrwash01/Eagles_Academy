<x-ui::card>
  <x-slot:header>
    <x-ui::section-title
      :title="__('dashboard::messages.chart.title')"
      :subtitle="__('dashboard::messages.chart.subtitle')"
    />
  </x-slot:header>

  @if ($hasData)
    <x-ui::bar-chart
      :series="$series"
      :primary-label="__('dashboard::messages.chart.revenue')"
      :secondary-label="__('dashboard::messages.chart.expenses')"
    />
  @else
    <p class="py-10 text-center text-[13.5px] text-content-muted">
      {{ __('dashboard::messages.chart.empty') }}
    </p>
  @endif
</x-ui::card>
