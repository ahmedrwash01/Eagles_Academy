<x-layout::app :title="__('inventory::messages.edit_item')">
  <x-ui::page-header :title="__('inventory::messages.edit_item')">
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('pos.shift.show')" variant="secondary">{{ __('inventory::messages.form.back') }}</x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  <form method="POST" action="{{ route('pos.inventory.products.update', $product) }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-6 space-y-4">
    @csrf @method('PUT')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.name_ar') }}</label><input type="text" name="name_ar" value="{{ old('name_ar', $product->name_ar) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.name_en') }}</label><input type="text" name="name_en" value="{{ old('name_en', $product->name_en) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.category') }}</label><select name="category" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm">@foreach ($categories as $c)<option value="{{ $c->value }}" @selected($product->category === $c)>{{ __($c->labelKey()) }}</option>@endforeach</select></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.price') }}</label><input type="number" step="0.01" min="1" name="price" value="{{ old('price', $product->price) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.kit_item') }}</label><select name="kit_item" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"><option value="">{{ __('inventory::messages.form.no_kit') }}</option>@foreach ($kitItems as $k)<option value="{{ $k->value }}" @selected($product->kit_item === $k)>{{ $k->value }}</option>@endforeach</select></div>
      <div><label class="block text-xs font-semibold">{{ __('inventory::messages.form.threshold') }}</label><input type="number" min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
    </div>
    <label class="inline-flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="has_sizes" value="1" @checked($product->has_sizes)> {{ __('inventory::messages.form.has_sizes') }}</label>
    <label class="inline-flex items-center gap-2 text-xs font-semibold ms-4"><input type="checkbox" name="is_active" value="1" @checked($product->is_active)> {{ __('inventory::messages.form.is_active') }}</label>
    <div class="flex justify-end"><x-ui::button type="submit" variant="primary">{{ __('inventory::messages.form.save') }}</x-ui::button></div>
  </form>
</x-layout::app>
