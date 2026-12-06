@props([
  'variant' => 'light',
  'label',
  'value',
  'note' => null,
  'icon' => null,
  'hint' => null,
])

@php
  $isDark = $variant === 'dark';
  $isSoftRed = $variant === 'soft-red';
@endphp

<div {{ $attributes->class([
  'relative flex flex-col justify-between rounded-card border p-5 transition-colors',
  'bg-ink border-ink-line text-on-ink' => $isDark,
  'bg-brand-soft border-brand-border text-content' => $isSoftRed,
  'bg-surface border-line text-content' => ! $isDark && ! $isSoftRed,
]) }}>
  <div class="flex items-start justify-between gap-4">
    <div class="space-y-1.5">
      <p @class([
        'text-[13px] font-semibold',
        'text-on-ink-muted' => $isDark,
        'text-brand-deep' => $isSoftRed,
        'text-content-muted' => ! $isDark && ! $isSoftRed,
      ])>
        {{ $label }}
      </p>
      <p class="font-heading text-[26px] font-extrabold leading-tight tracking-tight">
        {{ $value }}
      </p>
    </div>

    @if ($icon)
      <div @class([
        'flex size-11 shrink-0 items-center justify-center rounded-control border',
        'bg-ink-surface border-ink-outline text-brand-on-ink' => $isDark,
        'bg-surface border-brand-border text-brand' => $isSoftRed,
        'bg-brand-soft border-brand-border text-brand' => ! $isDark && ! $isSoftRed,
      ])>
        <x-dynamic-component :component="'lucide-' . $icon" class="size-5" />
      </div>
    @endif
  </div>

  @if ($note || $hint)
    <div class="mt-3 flex items-end justify-between gap-2">
      @if ($note)
        <p @class([
          'text-[12.5px] font-medium',
          'text-on-ink-soft' => $isDark,
          'text-brand-deep' => $isSoftRed,
          'text-content-muted' => ! $isDark && ! $isSoftRed,
        ])>
          {{ $note }}
        </p>
      @else
        <span></span>
      @endif

      @if ($hint)
        <div x-data="{ open: false }" class="relative shrink-0" @mouseenter="open = true" @mouseleave="open = false">
          <button
            type="button"
            @click="open = !open"
            @click.outside="open = false"
            aria-label="{{ $hint }}"
            @class([
              'flex size-5 items-center justify-center rounded-full border text-[11px] font-extrabold transition cursor-pointer',
              'border-white/20 bg-white/10 text-on-ink-muted hover:bg-white/20 hover:text-on-ink' => $isDark,
              'border-brand-border bg-surface text-brand-deep hover:bg-brand hover:text-on-brand' => $isSoftRed,
              'border-line-strong bg-surface-muted text-content-muted hover:border-brand hover:text-brand' => ! $isDark && ! $isSoftRed,
            ])
          >
            !
          </button>

          <div
            x-show="open"
            x-cloak
            x-transition
            class="absolute bottom-7 end-0 z-30 w-56 rounded-control border border-ink-line bg-ink px-3 py-2 text-[11.5px] leading-relaxed font-medium text-on-ink shadow-xl"
          >
            {{ $hint }}
          </div>
        </div>
      @endif
    </div>
  @endif
</div>
