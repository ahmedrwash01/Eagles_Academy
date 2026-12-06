@props([
  'label' => null,
  'checked' => false,
])

<label {{ $attributes->only('class')->class('inline-flex items-center gap-2.5 cursor-pointer select-none') }}>
  <input
    type="checkbox"
    @checked($checked)
    {{ $attributes->except('class')->class('size-4.5 rounded border border-outline bg-surface text-brand accent-brand focus:ring-brand/25') }}
  >
  @if ($label)
    <span class="text-[14px] text-content-secondary">{{ $label }}</span>
  @elseif ($slot->isNotEmpty())
    <span class="text-[14px] text-content-secondary">{{ $slot }}</span>
  @endif
</label>
