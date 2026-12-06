@props(['field', 'item'])
@php
    $isTop = in_array($field->name, ['title', 'subtitle'], true);
    $label = __('academy-pages::messages.fields.'.$field->name);
    $data = $item?->data ?? [];
@endphp
@if ($field->translatable)
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <x-ui::field :label="$label.' (AR)'" :error="$errors->first($isTop ? $field->name.'_ar' : 'data.'.$field->name.'_ar')" :required="$field->required">
            <x-ui::textarea :name="$isTop ? $field->name.'_ar' : 'data['.$field->name.'_ar]'" rows="3" :required="$field->required">{{ old($isTop ? $field->name.'_ar' : 'data.'.$field->name.'_ar', $isTop ? $item?->{$field->name.'_ar'} : ($data[$field->name.'_ar'] ?? '')) }}</x-ui::textarea>
        </x-ui::field>
        <x-ui::field :label="$label.' (EN)'" :error="$errors->first($isTop ? $field->name.'_en' : 'data.'.$field->name.'_en')">
            <x-ui::textarea :name="$isTop ? $field->name.'_en' : 'data['.$field->name.'_en]'" rows="3" dir="ltr">{{ old($isTop ? $field->name.'_en' : 'data.'.$field->name.'_en', $isTop ? $item?->{$field->name.'_en'} : ($data[$field->name.'_en'] ?? '')) }}</x-ui::textarea>
        </x-ui::field>
    </div>
@else
    <x-ui::field :label="$label" :error="$errors->first('data.'.$field->name)" :required="$field->required">
        <x-ui::textarea :name="'data['.$field->name.']'" rows="3" :required="$field->required">{{ old('data.'.$field->name, $data[$field->name] ?? '') }}</x-ui::textarea>
    </x-ui::field>
@endif
