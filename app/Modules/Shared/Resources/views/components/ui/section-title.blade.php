@props([
  'title',
  'subtitle' => null,
])

<div {{ $attributes->class('flex flex-wrap items-center justify-between gap-3') }}>
  <div>
    <h2 class="font-heading text-[19px] font-extrabold text-content">
      {{ $title }}
    </h2>
    @if ($subtitle)
      <p class="mt-0.5 text-[13px] text-content-muted">
        {{ $subtitle }}
      </p>
    @endif
  </div>

  @isset($actions)
    <div class="flex items-center gap-2">
      {{ $actions }}
    </div>
  @endisset
</div>
