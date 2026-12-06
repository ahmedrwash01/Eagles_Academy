@props(['field', 'item'])
@php
    $label = __('academy-pages::messages.fields.'.$field->name);
    $data = $item?->data ?? [];
    $current = old('data.'.$field->name, $data[$field->name] ?? '');
@endphp
<x-ui::field :label="$label" :error="$errors->first('data.'.$field->name)" :required="$field->required">
    <select name="data[{{ $field->name }}]" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
        @foreach ($field->options as $val => $optLabel)
            <option value="{{ $val }}" @selected($current === $val)>{{ __($optLabel) }}</option>
        @endforeach
    </select>
</x-ui::field>
