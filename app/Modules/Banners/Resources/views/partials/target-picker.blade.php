@props(['banner', 'targets', 'screens', 'targetOptions'])

<x-ui::target-picker
    :targets="$targets"
    :screens="$screens"
    :target-options="$targetOptions"
    :selected-type="old('target_type', $banner?->target_type->value ?? 'none')"
    :selected-id="old('target_id', $banner?->target_id)"
    :selected-value="old('target_value', $banner?->target_value)"
/>
