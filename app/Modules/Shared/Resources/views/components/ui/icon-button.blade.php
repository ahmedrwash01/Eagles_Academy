@props([
  'variant' => 'outline',
  'size' => 'md',
  'type' => 'button',
  'href' => null,
  'label' => '',
])

@php
  $variants = [
    'primary' => 'bg-brand text-on-brand border-transparent hover:bg-brand-pressed',
    'dark' => 'bg-strong text-on-strong border-transparent hover:opacity-90',
    'outline' => 'bg-surface text-content-secondary border-line-strong hover:bg-surface-muted hover:text-content',
    'ghost' => 'bg-transparent text-content-secondary border-transparent hover:bg-surface-muted hover:text-content',
    'ink' => 'bg-ink-raised text-on-ink-soft border-ink-line hover:bg-ink-surface hover:text-on-ink',
  ];

  $sizes = [
    'sm' => 'size-9',
    'md' => 'size-10',
    'lg' => 'size-11',
  ];

  $classes = 'inline-flex items-center justify-center rounded-control border transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none shrink-0 '
    . ($variants[$variant] ?? $variants['outline']) . ' '
    . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
  <a href="{{ $href }}" aria-label="{{ $label }}" {{ $attributes->class($classes) }}>
    {{ $slot }}
  </a>
@else
  <button type="{{ $type }}" aria-label="{{ $label }}" {{ $attributes->class($classes) }}>
    {{ $slot }}
  </button>
@endif
