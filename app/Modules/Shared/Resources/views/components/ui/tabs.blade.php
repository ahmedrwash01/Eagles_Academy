@props([
  'items' => [],
  'active' => null,
])

<div {{ $attributes->class('inline-flex flex-wrap items-center gap-1 rounded-control border border-line bg-surface-muted p-1') }}>
  @foreach ($items as $key => $item)
    @php
      $label = is_array($item) ? ($item['label'] ?? '') : $item;
      $href = is_array($item) ? ($item['href'] ?? '#') : '#';
      $isActive = (string) $active === (string) $key;
    @endphp
    <a
      href="{{ $href }}"
      @class([
        'rounded-[10px] px-3.5 py-1.5 text-[13.5px] font-semibold transition-all whitespace-nowrap',
        'bg-segment-thumb text-content shadow-xs' => $isActive,
        'text-content-muted hover:text-content' => ! $isActive,
      ])
    >
      {{ $label }}
    </a>
  @endforeach
  {{ $slot }}
</div>
