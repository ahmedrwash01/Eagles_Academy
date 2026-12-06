@props([
  'series' => [],
  'primaryLabel' => '',
  'secondaryLabel' => '',
])

@php
  $max = 1.0;
  foreach ($series as $point) {
    $max = max($max, (float) ($point['primary'] ?? 0), (float) ($point['secondary'] ?? 0));
  }
@endphp

<div {{ $attributes->class('space-y-4') }}>
  <div class="flex flex-wrap items-center gap-5 text-[12.5px] font-semibold text-content-muted">
    <span class="inline-flex items-center gap-2">
      <span class="size-2.5 rounded-full bg-strong"></span>
      <span>{{ $primaryLabel }}</span>
    </span>
    <span class="inline-flex items-center gap-2">
      <span class="size-2.5 rounded-full bg-brand"></span>
      <span>{{ $secondaryLabel }}</span>
    </span>
  </div>

  <div class="grid grid-cols-6 items-end gap-2 sm:gap-4 pt-6">
    @foreach ($series as $point)
      @php
        $primary = (float) ($point['primary'] ?? 0);
        $secondary = (float) ($point['secondary'] ?? 0);
        $primaryHeight = $primary > 0 ? max(8, (int) round(($primary / $max) * 140)) : 4;
        $secondaryHeight = $secondary > 0 ? max(8, (int) round(($secondary / $max) * 140)) : 4;
      @endphp

      <div class="flex flex-col items-center gap-2">
        <div class="flex h-[168px] items-end justify-center gap-1.5 w-full">
          <div class="flex flex-col items-center gap-1">
            @if (! empty($point['primary_label']))
              <span class="text-[11px] font-bold text-content-secondary tabular-nums">
                {{ $point['primary_label'] }}
              </span>
            @endif
            <div
              class="w-4 sm:w-5 rounded-t-md bg-strong transition-all"
              style="height: {{ $primaryHeight }}px"
              title="{{ $primaryLabel }}: {{ $point['primary_formatted'] ?? $primary }}"
            ></div>
          </div>

          <div
            class="w-4 sm:w-5 rounded-t-md bg-brand transition-all"
            style="height: {{ $secondaryHeight }}px"
            title="{{ $secondaryLabel }}: {{ $point['secondary_formatted'] ?? $secondary }}"
          ></div>
        </div>

        <span class="text-[12px] font-semibold text-content-muted truncate max-w-full">
          {{ $point['label'] }}
        </span>
      </div>
    @endforeach
  </div>
</div>
