@props([
  'value' => 0,
  'variant' => 'brand',
  'label' => null,
  'showPercentage' => true,
])

@php
  $clamped = max(0, min(100, (int) $value));
  $bars = [
    'brand' => 'bg-brand',
    'pitch' => 'bg-pitch',
    'info' => 'bg-info',
    'warning' => 'bg-warning',
  ];
@endphp

<div {{ $attributes->class('space-y-1.5') }}>
  @if ($label || $showPercentage)
    <div class="flex items-center justify-between gap-2 text-[12.5px] font-semibold">
      <span class="text-content-secondary">{{ $label }}</span>
      @if ($showPercentage)
        <span class="text-content-muted">{{ $clamped }}%</span>
      @endif
    </div>
  @endif

  <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-muted">
    <div
      class="h-full rounded-full transition-all duration-300 {{ $bars[$variant] ?? $bars['brand'] }}"
      style="width: {{ $clamped }}%"
    ></div>
  </div>
</div>
