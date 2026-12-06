@props(['status'])

<x-ui::badge :variant="$status->variant()">
  {{ __($status->labelKey()) }}
</x-ui::badge>
