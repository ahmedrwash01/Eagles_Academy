@props([
  'variant' => 'primary',
  'size' => 'md',
  'type' => 'button',
  'href' => null,
])

@php
  $variants = [
    'primary' => 'bg-brand text-on-brand border-transparent hover:bg-brand-pressed',
    'dark' => 'bg-strong text-on-strong border-transparent hover:opacity-90',
    'outline' => 'bg-surface text-content border-line-strong hover:bg-surface-muted',
    'danger-outline' => 'bg-surface text-brand border-brand-border hover:bg-brand-soft',
    'ghost' => 'bg-transparent text-content-secondary border-transparent hover:bg-surface-muted',
  ];

  $sizes = [
    'sm' => 'h-9 px-3.5 text-[13px] gap-1.5',
    'md' => 'h-11 px-4 text-[14px] gap-2',
    'lg' => 'h-12 px-5 text-[15px] gap-2',
  ];

  $classes = 'inline-flex items-center justify-center rounded-control border font-semibold transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none whitespace-nowrap '
    . ($variants[$variant] ?? $variants['primary']) . ' '
    . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
  <a href="{{ $href }}" {{ $attributes->class($classes) }}>
    {{ $slot }}
  </a>
@else
  <button type="{{ $type }}" {{ $attributes->class($classes) }}>
    {{ $slot }}
  </button>
@endif
