@props(['field', 'item'])
@php
    $label = __('academy-pages::messages.fields.'.$field->name);
    $data = $item?->data ?? [];
    $step = $field->type === 'money' ? '0.01' : '1';
@endphp
<x-ui::field :label="$label" :error="$errors->first('data.'.$field->name)" :required="$field->required">
    <input type="number" step="{{ $step }}" name="data[{{ $field->name }}]" value="{{ old('data.'.$field->name, $data[$field->name] ?? '') }}" @required($field->required) class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus-visible:outline-none">
</x-ui::field>
