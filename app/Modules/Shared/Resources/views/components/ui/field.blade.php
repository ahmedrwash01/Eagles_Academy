@props([
  'label' => null,
  'for' => null,
  'hint' => null,
  'error' => null,
  'required' => false,
])

<div {{ $attributes->class('space-y-1.5') }}>
  @if ($label)
    <label
      @if ($for) for="{{ $for }}" @endif
      class="block text-[13.5px] font-semibold text-content"
    >
      {{ $label }}
      @if ($required)
        <span class="text-brand" aria-hidden="true">*</span>
      @endif
    </label>
  @endif

  {{ $slot }}

  @if ($error)
    <p class="text-[12.5px] font-medium text-brand">{{ $error }}</p>
  @elseif ($hint)
    <p class="text-[12.5px] text-content-muted">{{ $hint }}</p>
  @endif
</div>
