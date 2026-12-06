<div class="space-y-2">
  <div class="flex items-center justify-between text-[12px] font-semibold text-content-muted">
    <span>
      <span x-text="startersCount()"></span> / 11
    </span>
    <div class="flex items-center gap-1.5">
      <span>{{ __('lineup::messages.attack_direction') }}</span>
      <x-lucide-arrow-right class="size-4 rtl-flip text-brand" />
    </div>
  </div>

  <div
    class="relative w-full overflow-hidden rounded-card border border-line select-none"
    style="aspect-ratio: 16 / 10; background: repeating-linear-gradient(90deg, var(--pitch) 0 10%, var(--pitch-alt) 10% 20%);"
  >
    <div class="pointer-events-none absolute inset-3 rounded-control border-2" style="border-color: var(--pitch-line);">
      <div class="absolute inset-y-0 start-1/2 w-0.5 -translate-x-1/2" style="background: var(--pitch-line);"></div>
      <div class="absolute start-1/2 top-1/2 size-24 -translate-x-1/2 -translate-y-1/2 rounded-full border-2" style="border-color: var(--pitch-line);"></div>
      <div class="absolute start-0 top-1/2 h-1/2 w-[14%] -translate-y-1/2 border-2 border-s-0" style="border-color: var(--pitch-line);"></div>
      <div class="absolute end-0 top-1/2 h-1/2 w-[14%] -translate-y-1/2 border-2 border-e-0" style="border-color: var(--pitch-line);"></div>
    </div>

    <template x-for="slot in currentLayout()" :key="slot.index">
      <button
        type="button"
        :draggable="!isLocked && slots[slot.index] !== null"
        x-on:click="selectSlot(slot.index)"
        x-on:dragstart="startDrag($event, 'slot', slot.index)"
        x-on:dragend="endDrag()"
        x-on:dragover.prevent="dragOverTarget = { source: 'slot', index: slot.index }"
        x-on:dragleave="if (isDragOver('slot', slot.index)) dragOverTarget = null"
        x-on:drop.prevent="dropOnSlot(slot.index)"
        :style="`inset-inline-start: ${slot.x}%; top: ${slot.y}%;`"
        class="absolute flex flex-col items-center gap-1 ltr:-translate-x-1/2 rtl:translate-x-1/2 -translate-y-1/2 focus:outline-none"
      >
        <span
          :class="[
            slots[slot.index] === null
              ? 'border-2 border-dashed border-white/80 bg-black/30 text-white/90'
              : (slot.index === 0 ? 'bg-ink text-on-ink ring-2 ring-white/90' : 'bg-brand text-on-brand ring-2 ring-white/90'),
            (isSelected('slot', slot.index) || isDragOver('slot', slot.index)) ? 'scale-110 ring-4' : '',
          ]"
          :style="(isSelected('slot', slot.index) || isDragOver('slot', slot.index)) ? 'box-shadow: 0 0 0 4px var(--swap-highlight);' : 'box-shadow: 0 2px 6px var(--marker-shadow);'"
          class="flex size-10 items-center justify-center rounded-full font-heading text-[13px] font-extrabold transition"
          x-text="playerOf(slots[slot.index])?.jersey ?? (slot.index + 1)"
        ></span>

        <span
          class="max-w-28 truncate rounded-full px-2.5 py-0.5 text-[11px] font-semibold text-white"
          :class="slots[slot.index] === null ? 'opacity-80' : ''"
          style="background: var(--marker-label); box-shadow: 0 2px 6px var(--marker-shadow);"
          x-text="playerOf(slots[slot.index])?.name ?? slot.role"
        ></span>
      </button>
    </template>
  </div>
</div>
