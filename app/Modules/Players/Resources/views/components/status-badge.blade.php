@props(['status'])

@use('App\Modules\Players\Enums\PlayerStatus')

@php
  $variant = match ($status) {
    PlayerStatus::Active => 'success',
    PlayerStatus::Pending => 'warning',
    PlayerStatus::Suspended, PlayerStatus::Rejected => 'soft-red',
    PlayerStatus::Frozen => 'neutral',
  };
@endphp

<x-ui::badge :variant="$variant" {{ $attributes }}>
  {{ __("players::messages.statuses.{$status->value}") }}
</x-ui::badge>
