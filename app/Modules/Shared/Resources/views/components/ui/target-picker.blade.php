@props(['targets', 'screens', 'targetOptions', 'selectedType' => 'none', 'selectedId' => null, 'selectedValue' => null])

@php
    $initialType = old('target_type', $selectedType);
    $initialValue = old('target_value', $selectedValue);
    $initialId = old('target_id', $selectedId);
@endphp

<div
    x-data="{
        targetType: @js($initialType),
        targetValue: @js($initialValue ?? ($screens[0]->value ?? '')),
        targetId: @js($initialId ?? ''),
        options: @js($targetOptions),
        syncSelection() {
            if (this.targetType === 'app_screen') {
                const validScreens = @js(array_map(fn ($s) => $s->value, $screens));
                if (! validScreens.includes(this.targetValue)) {
                    this.targetValue = validScreens[0] || '';
                }
            } else if (this.targetType === 'academy_section') {
                const list = this.options['academy_section'] || [];
                if (list.length > 0 && ! list.some(o => String(o.id) === String(this.targetValue))) {
                    this.targetValue = String(list[0].id);
                }
            } else if (['news', 'trip', 'event', 'complaint', 'player'].includes(this.targetType)) {
                const list = this.options[this.targetType] || [];
                if (list.length > 0 && ! list.some(o => String(o.id) === String(this.targetId))) {
                    this.targetId = String(list[0].id);
                }
            }
        }
    }"
    x-init="syncSelection(); $watch('targetType', () => syncSelection())"
    class="grid grid-cols-1 gap-3 sm:grid-cols-2"
>
    <x-ui::field :label="__('banners::messages.fields.target_type')" :error="$errors->first('target_type')">
        <select name="target_type" x-model="targetType" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
            @foreach ($targets as $t)
                <option value="{{ $t->value }}">{{ $t->label() }}</option>
            @endforeach
        </select>
    </x-ui::field>

    <div x-show="targetType === 'link'" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_url')" :error="$errors->first('target_value')">
            <x-ui::input name="target_value" x-model="targetValue" dir="ltr" ::disabled="targetType !== 'link'" />
        </x-ui::field>
    </div>

    <div x-show="targetType === 'app_screen'" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_item')" :error="$errors->first('target_value')">
            <select name="target_value" x-model="targetValue" x-bind:disabled="targetType !== 'app_screen'" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                @foreach ($screens as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </x-ui::field>
    </div>

    <div x-show="targetType === 'academy_section'" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_item')" :error="$errors->first('target_value')">
            <select name="target_value" x-model="targetValue" x-bind:disabled="targetType !== 'academy_section'" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                <template x-if="(options['academy_section'] || []).length === 0">
                    <option value="">{{ app()->getLocale() === 'ar' ? 'لا توجد عناصر متاحة' : 'No items available' }}</option>
                </template>
                <template x-for="opt in (options['academy_section'] || [])" :key="opt.id">
                    <option :value="opt.id" x-text="opt.label"></option>
                </template>
            </select>
        </x-ui::field>
    </div>

    <div x-show="['news', 'trip', 'event', 'complaint', 'player'].includes(targetType)" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_item')" :error="$errors->first('target_id')">
            <select name="target_id" x-model="targetId" x-bind:disabled="!['news', 'trip', 'event', 'complaint', 'player'].includes(targetType)" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                <template x-if="(options[targetType] || []).length === 0">
                    <option value="">{{ app()->getLocale() === 'ar' ? 'لا توجد عناصر متاحة' : 'No items available' }}</option>
                </template>
                <template x-for="opt in (options[targetType] || [])" :key="opt.id">
                    <option :value="opt.id" x-text="opt.label"></option>
                </template>
            </select>
        </x-ui::field>
    </div>
</div>
