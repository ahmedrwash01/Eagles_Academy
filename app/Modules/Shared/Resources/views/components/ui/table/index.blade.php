<div {{ $attributes->class('overflow-hidden rounded-card border border-line bg-surface') }}>
  <div class="overflow-x-auto">
    <table class="w-full border-collapse text-start text-[14px]">
      @isset($head)
        <thead class="border-b border-divider bg-surface-muted/60">
          {{ $head }}
        </thead>
      @endisset

      <tbody class="divide-y divide-divider">
        {{ $slot }}
      </tbody>
    </table>
  </div>
</div>
