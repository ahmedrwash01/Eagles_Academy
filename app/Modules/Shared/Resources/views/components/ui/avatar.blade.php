@props([
  'src' => null,
  'alt' => '',
  'initials' => '?',
  'size' => 'md',
  'tone' => 'surface',
])

@php
  $sizes = [
    'sm' => 'size-8 text-[12px]',
    'md' => 'size-10 text-[13.5px]',
    'lg' => 'size-12 text-[16px]',
  ];

  $tones = [
    'surface' => 'bg-brand-soft text-brand border-brand-border',
    'ink' => 'bg-ink-surface text-on-ink border-ink-outline',
  ];

  $classes = 'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full border font-heading font-extrabold select-none '
    . ($sizes[$size] ?? $sizes['md']) . ' '
    . ($tones[$tone] ?? $tones['surface']);
@endphp

<span {{ $attributes->class($classes) }}>
  @if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" class="size-full object-cover">
  @else
    {{ $initials }}
  @endif
</span>
