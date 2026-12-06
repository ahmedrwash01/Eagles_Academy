@props(['targets', 'screens', 'targetOptions', 'selectedType' => 'none', 'selectedId' => null, 'selectedValue' => null])

<div x-data="{ targetType: @js($selectedType), options: @js($targetOptions) }" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    <x-ui::field :label="__('banners::messages.fields.target_type')" :error="$errors->first('target_type')">
        <select name="target_type" x-model="targetType" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
            @foreach ($targets as $t)
                <option value="{{ $t->value }}">{{ $t->label() }}</option>
            @endforeach
        </select>
    </x-ui::field>

    <div x-show="targetType === 'link'" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_url')" :error="$errors->first('target_value')">
            <x-ui::input name="target_value" :value="old('target_value', $selectedValue)" dir="ltr" ::disabled="targetType !== 'link'" />
        </x-ui::field>
    </div>

    <div x-show="targetType === 'app_screen'" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_item')" :error="$errors->first('target_value')">
            <select name="target_value" ::disabled="targetType !== 'app_screen'" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                @foreach ($screens as $s)
                    <option value="{{ $s->value }}" @selected(old('target_value', $selectedValue) === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </x-ui::field>
    </div>

    <div x-show="targetType === 'academy_section'" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_item')" :error="$errors->first('target_value')">
            <select name="target_value" ::disabled="targetType !== 'academy_section'" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                <template x-for="opt in (options['academy_section'] || [])" :key="opt.id">
                    <option :value="opt.id" x-text="opt.label" :selected="opt.id == @js(old('target_value', $selectedValue))"></option>
                </template>
            </select>
        </x-ui::field>
    </div>

    <div x-show="['news', 'trip', 'event', 'complaint', 'player'].includes(targetType)" x-cloak>
        <x-ui::field :label="__('banners::messages.fields.target_item')" :error="$errors->first('target_id')">
            <select name="target_id" ::disabled="!['news', 'trip', 'event', 'complaint', 'player'].includes(targetType)" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                <template x-for="opt in (options[targetType] || [])" :key="opt.id">
                    <option :value="opt.id" x-text="opt.label" :selected="opt.id == @js(old('target_id', $selectedId))"></option>
                </template>
            </select>
        </x-ui::field>
    </div>
</div>
