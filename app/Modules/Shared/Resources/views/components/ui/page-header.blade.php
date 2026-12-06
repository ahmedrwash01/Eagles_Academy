@props([
  'title',
  'subtitle' => null,
])

<div {{ $attributes->class('mb-6 flex flex-wrap items-start justify-between gap-4') }}>
  <div class="space-y-1">
    @isset($breadcrumb)
      <div class="text-[12.5px] font-medium text-content-muted">
        {{ $breadcrumb }}
      </div>
    @endisset

    <h1 class="font-heading text-[26px] font-extrabold text-content leading-tight">
      {{ $title }}
    </h1>

    @if ($subtitle)
      <p class="text-[14px] text-content-muted">
        {{ $subtitle }}
      </p>
    @endif
  </div>

  @isset($actions)
    <div class="flex flex-wrap items-center gap-2.5 ms-auto">
      {{ $actions }}
    </div>
  @endisset
</div>
