@props([
  'padded' => true,
])

<div {{ $attributes->class('rounded-card border border-line bg-surface overflow-hidden') }}>
  @isset($header)
    <div class="border-b border-divider px-6 py-4">
      {{ $header }}
    </div>
  @endisset

  <div @class(['p-6' => $padded])>
    {{ $slot }}
  </div>

  @isset($footer)
    <div class="border-t border-divider bg-surface-muted/40 px-6 py-4">
      {{ $footer }}
    </div>
  @endisset
</div>
