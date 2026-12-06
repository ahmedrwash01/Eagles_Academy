@props([
  'rows' => 3,
  'invalid' => false,
])

<textarea
  rows="{{ $rows }}"
  {{ $attributes->class([
    'block w-full rounded-control border bg-surface px-3.5 py-2.5 text-[14.5px] text-content placeholder:text-content-hint transition-colors',
    'focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/15',
    'disabled:bg-surface-muted disabled:text-content-muted disabled:cursor-not-allowed',
    'border-brand' => $invalid,
    'border-line-strong' => ! $invalid,
  ]) }}
>{{ $slot }}</textarea>
