@props([
  'variant' => 'info',
  'title' => null,
])

@php
  $styles = [
    'info' => 'border-info/25 bg-info/10 text-info',
    'warning' => 'border-warning/25 bg-warning/10 text-warning',
    'success' => 'border-pitch/25 bg-pitch/10 text-pitch',
    'danger' => 'border-brand-border bg-brand-soft text-brand-deep',
  ];

  $icons = [
    'info' => 'info',
    'warning' => 'alert-triangle',
    'success' => 'check-circle-2',
    'danger' => 'alert-circle',
  ];

  $style = $styles[$variant] ?? $styles['info'];
  $icon = $icons[$variant] ?? 'info';
@endphp

<div role="alert" {{ $attributes->class("flex items-start gap-3 rounded-control border px-4 py-3 text-[13.5px] {$style}") }}>
  <x-dynamic-component :component="'lucide-' . $icon" class="mt-0.5 size-4.5 shrink-0" />
  <div class="min-w-0 flex-1">
    @if ($title)
      <p class="font-semibold">{{ $title }}</p>
    @endif
    <div class="text-content-secondary">{{ $slot }}</div>
  </div>
</div>
