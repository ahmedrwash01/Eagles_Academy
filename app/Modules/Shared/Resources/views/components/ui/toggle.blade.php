@props([
  'label' => null,
  'checked' => false,
  'name' => null,
  'id' => null,
])

<label {{ $attributes->only('class')->class('inline-flex items-center gap-3 cursor-pointer select-none') }}>
  <span class="relative inline-flex items-center">
    <input
      type="checkbox"
      @if ($name) name="{{ $name }}" @endif
      @if ($id) id="{{ $id }}" @endif
      @checked($checked)
      {{ $attributes->except('class')->class('peer sr-only') }}
    >
    <span class="h-6 w-11 rounded-full border border-line-strong bg-surface-muted transition-colors peer-checked:border-brand peer-checked:bg-brand"></span>
    <span class="pointer-events-none absolute start-0.5 size-5 rounded-full bg-surface shadow-sm transition-transform peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
  </span>
  @if ($label)
    <span class="text-[14px] text-content-secondary">{{ $label }}</span>
  @elseif ($slot->isNotEmpty())
    <span class="text-[14px] text-content-secondary">{{ $slot }}</span>
  @endif
</label>
