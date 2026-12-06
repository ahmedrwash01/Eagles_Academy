@props([
  'options' => [],
  'selected' => null,
  'placeholder' => null,
  'invalid' => false,
])

<select
  {{ $attributes->class([
    'block w-full h-11 rounded-control border bg-surface px-3.5 text-[14.5px] text-content transition-colors',
    'focus:outline-none focus:border-brand focus:ring-2 focus:ring-brand/15',
    'disabled:bg-surface-muted disabled:text-content-muted disabled:cursor-not-allowed',
    'border-brand' => $invalid,
    'border-line-strong' => ! $invalid,
  ]) }}
>
  @if ($placeholder !== null)
    <option value="">{{ $placeholder }}</option>
  @endif

  @foreach ($options as $value => $label)
    <option value="{{ $value }}" @selected((string) $selected === (string) $value)>
      {{ $label }}
    </option>
  @endforeach

  {{ $slot }}
</select>
