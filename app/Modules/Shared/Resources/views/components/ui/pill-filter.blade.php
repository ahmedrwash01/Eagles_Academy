@props([
  'active' => false,
  'count' => null,
  'href' => null,
])

@php
  $classes = 'inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-[13px] font-semibold transition-colors whitespace-nowrap '
    . ($active
      ? 'bg-strong text-on-strong border-transparent'
      : 'bg-surface text-content-secondary border-line-strong hover:bg-surface-muted');
@endphp

@if ($href)
  <a href="{{ $href }}" {{ $attributes->class($classes) }}>
    <span>{{ $slot }}</span>
    @if ($count !== null)
      <span @class([
        'rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none',
        'bg-surface/20 text-on-strong' => $active,
        'bg-surface-muted text-content-muted' => ! $active,
      ])>
        {{ $count }}
      </span>
    @endif
  </a>
@else
  <button type="button" {{ $attributes->class($classes) }}>
    <span>{{ $slot }}</span>
    @if ($count !== null)
      <span @class([
        'rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none',
        'bg-surface/20 text-on-strong' => $active,
        'bg-surface-muted text-content-muted' => ! $active,
      ])>
        {{ $count }}
      </span>
    @endif
  </button>
@endif
