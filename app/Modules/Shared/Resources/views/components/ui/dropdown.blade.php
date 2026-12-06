@props([
  'align' => 'end',
])

@php
  $alignment = $align === 'start' ? 'start-0' : 'end-0';
@endphp

<div
  x-data="{ open: false }"
  x-on:keydown.escape.window="open = false"
  x-on:click.outside="open = false"
  {{ $attributes->class('relative inline-block text-start') }}
>
  <div x-on:click="open = !open">
    {{ $trigger }}
  </div>

  <div
    x-show="open"
    x-cloak
    x-transition
    x-on:click="open = false"
    class="absolute {{ $alignment }} z-40 mt-2 min-w-48 rounded-control border border-line bg-surface p-1.5 ea-shadow-popover"
  >
    {{ $slot }}
  </div>
</div>
