@props(['billing'])

@use('App\Modules\Billing\Enums\SubscriptionDisplay')

@php
  $state = $billing['state'] ?? SubscriptionDisplay::None;
  $plan = $billing['planName'] ?? null;

  $label = $state === SubscriptionDisplay::Paid && $plan
    ? __($state->labelKey()) . ' · ' . $plan
    : __($state->labelKey());
@endphp

<x-ui::badge :variant="$state->badgeVariant()" {{ $attributes }}>
  {{ $label }}
</x-ui::badge>
