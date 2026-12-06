<x-layout::app :title="__('academy-pages::messages.page_title')">
    <x-ui::page-header :title="__('academy-pages::messages.sections.'.$definition->key())">
        <x-slot:actions>
            <x-ui::button variant="outline" :href="route('academy-pages.index', ['section' => $section->key])">{{ __('academy-pages::messages.actions.back') }}</x-ui::button>
        </x-slot:actions>
    </x-ui::page-header>

    <x-ui::card>
        @php
            $action = $item ? route('academy.items.update', [$section, $item]) : route('academy.items.store', $section);
        @endphp
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if ($item)
                @method('PUT')
            @endif

            @foreach ($schema->fields as $field)
                @php $partial = in_array($field->type, ['textarea', 'number', 'money', 'select'], true) ? ($field->type === 'money' ? 'number' : $field->type) : 'text'; @endphp
                @include('academy-pages::partials.fields.'.$partial, ['field' => $field, 'item' => $item])
            @endforeach

            @if ($schema->hasImage)
                <x-ui::field :label="__('academy-pages::messages.fields.image')" :error="$errors->first('image')">
                    @if ($item?->imageUrl())
                        <div class="mb-2 flex items-center gap-3">
                            <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" class="h-14 w-14 rounded object-cover">
                            <label class="inline-flex items-center gap-1.5 text-xs text-status-danger">
                                <input type="checkbox" name="remove_image" value="1">
                                <span>{{ __('academy-pages::messages.fields.remove_image') }}</span>
                            </label>
                        </div>
                    @endif
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-xs">
                </x-ui::field>
            @endif

            <div class="flex justify-end">
                <x-ui::button type="submit" variant="primary">{{ __('academy-pages::messages.actions.save_item') }}</x-ui::button>
            </div>
        </form>
    </x-ui::card>
</x-layout::app>
