<x-layout::app :title="__('inventory::messages.new_item')">
  <x-ui::page-header :title="__('inventory::messages.new_item')">
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('pos.shift.show')" variant="secondary">{{ __('inventory::messages.form.back') }}</x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  <form method="POST" action="{{ route('pos.inventory.products.store') }}" x-data="{ sized: true }" class="max-w-2xl rounded-2xl border border-line bg-surface p-6 space-y-4">
    @csrf
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.name_ar') }}</label><input type="text" name="name_ar" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.name_en') }}</label><input type="text" name="name_en" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.category') }}</label><select name="category" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm">@foreach ($categories as $c)<option value="{{ $c->value }}">{{ __($c->labelKey()) }}</option>@endforeach</select></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.price') }}</label><input type="number" step="0.01" min="1" name="price" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.kit_item') }}</label><select name="kit_item" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"><option value="">{{ __('inventory::messages.form.no_kit') }}</option>@foreach ($kitItems as $k)<option value="{{ $k->value }}">{{ $k->value }}</option>@endforeach</select></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.threshold') }}</label><input type="number" min="0" name="low_stock_threshold" value="3" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
    </div>
    <label class="inline-flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="has_sizes" value="1" x-model="sized"> {{ __('inventory::messages.form.has_sizes') }}</label>
    <div x-show="sized" class="grid grid-cols-5 gap-2">
      @foreach ($kitSizes as $size)
        <div><label class="block text-xs">{{ $size }}</label><input type="number" min="0" name="quantities[{{ $size }}]" value="0" class="mt-1 w-full rounded-lg border border-line px-2 py-1 text-xs"></div>
      @endforeach
    </div>
    <div x-show="!sized"><label class="block text-xs font-semibold">{{ __('inventory::messages.form.initial_qty') }}</label><input type="number" min="0" name="flat_quantity" value="0" class="mt-1 w-40 rounded-xl border border-line px-3 py-2 text-sm"></div>
    <div class="flex justify-end"><x-ui::button type="submit" variant="primary">{{ __('inventory::messages.form.save') }}</x-ui::button></div>
  </form>
</x-layout::app>
