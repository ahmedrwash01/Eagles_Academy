<div class="rounded-2xl border border-line bg-surface p-5 space-y-4">
  <div class="flex flex-wrap gap-2">
    <button type="button" @click="category = 'all'" :class="category === 'all' ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary'" class="rounded-full px-3 py-1 text-xs font-medium">
      {{ __('pos::messages.categories.all') }}
    </button>
    @foreach ($categories as $cat)
      <button type="button" @click="category = '{{ $cat->value }}'" :class="category === '{{ $cat->value }}' ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary'" class="rounded-full px-3 py-1 text-xs font-medium">
        {{ __($cat->labelKey()) }}
      </button>
    @endforeach
  </div>

  <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($catalogItems as $item)
      @php
        $itemPayload = [
            'kind' => $item->kind->value,
            'category' => $item->category->value,
            'itemId' => $item->itemId,
            'name' => $item->name,
            'hasSizes' => $item->hasSizes,
            'sizes' => $item->sizes,
        ];
      @endphp
      <button
        type="button"
        x-show="category === 'all' || category === '{{ $item->category->value }}'"
        @click="addItem(@js($itemPayload))"
        class="flex flex-col justify-between rounded-xl border border-line p-3.5 text-start transition hover:border-slate-900"
      >
        <div>
          <div class="flex items-start justify-between gap-2">
            <span class="text-sm font-semibold text-content">{{ $item->name }}</span>
            @if ($item->tag)
              <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $item->tagDanger ? 'bg-rose-100 text-rose-700' : 'bg-surface-muted text-content-muted' }}">{{ $item->tag }}</span>
            @endif
          </div>
          @if ($item->subtitle)
            <div class="mt-0.5 text-xs text-content-muted">{{ $item->subtitle }}</div>
          @endif
        </div>
        <div class="mt-3 text-sm font-bold text-content tabular-nums">{{ number_format((float) $item->price, 0) }} {{ __('pos::messages.currency') }}</div>
      </button>
    @endforeach
  </div>

  <div x-show="sizePickerItem" x-cloak class="rounded-xl border border-line bg-surface-muted p-4 space-y-2">
    <div class="flex items-center justify-between text-xs font-semibold text-content">
      <span x-text="sizePickerItem?.name + ' — {{ __('pos::messages.catalog.pick_size') }}'"></span>
      <button type="button" @click="sizePickerItem = null" class="text-content-hint hover:text-content-secondary">×</button>
    </div>
    <div class="flex flex-wrap gap-2">
      <template x-for="s in (sizePickerItem?.sizes || [])" :key="s.size">
        <button type="button" :disabled="s.quantity <= 0" @click="addItem(sizePickerItem, s.size)" class="rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-medium disabled:opacity-40">
          <span x-text="s.size + ' (' + s.quantity + ')'"></span>
        </button>
      </template>
    </div>
  </div>
</div>
