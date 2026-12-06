@props([
  'icon' => 'inbox',
  'title',
  'description' => null,
])

<div {{ $attributes->class('flex flex-col items-center justify-center rounded-card border border-line bg-surface px-6 py-12 text-center') }}>
  <div class="mb-4 flex size-14 items-center justify-center rounded-full border border-brand-border bg-brand-soft text-brand">
    <x-dynamic-component :component="'lucide-' . $icon" class="size-6" />
  </div>

  <h3 class="font-heading text-[19px] font-extrabold text-content">
    {{ $title }}
  </h3>

  @if ($description)
    <p class="mt-1.5 max-w-md text-[14px] text-content-muted">
      {{ $description }}
    </p>
  @endif

  @isset($actions)
    <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
      {{ $actions }}
    </div>
  @endisset
</div>
