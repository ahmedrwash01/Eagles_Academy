@props([
  'variant' => 'neutral',
])

@php
  $variants = [
    'neutral' => 'bg-surface-muted text-content-secondary border-line',
    'dark' => 'bg-strong text-on-strong border-transparent',
    'red' => 'bg-brand text-on-brand border-transparent',
    'soft-red' => 'bg-brand-soft text-brand-deep border-brand-border',
    'success' => 'bg-pitch/12 text-pitch border-pitch/25',
    'warning' => 'bg-warning/12 text-warning border-warning/25',
  ];

  $classes = 'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[12px] font-semibold leading-5 whitespace-nowrap '
    . ($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->class($classes) }}>
  {{ $slot }}
</span>
