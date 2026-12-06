@use('App\Modules\Players\Support\PhoneNumber')
@props(['card'])

@php
  $coach = $card['coach'];
  $initials = mb_substr(trim($coach->name), 0, 2);
  $normalizedPhone = PhoneNumber::normalise($coach->phone);
  $metricCols = count($card['metrics']) >= 3 ? 'grid-cols-3' : 'grid-cols-2';
@endphp

<x-ui::card :padded="false" class="flex h-full flex-col">
  <div class="flex flex-1 flex-col gap-4 p-5">
    <div class="flex items-start justify-between gap-2">
      <div class="flex min-w-0 flex-1 items-center gap-3">
        <x-ui::avatar :initials="$initials" size="lg" class="shrink-0" />
        <div class="min-w-0 flex-1">
          <h3 class="font-heading text-[15.5px] font-extrabold leading-snug text-content">{{ $coach->name }}</h3>
          <p class="mt-0.5 text-[12.5px] leading-snug text-content-muted">
            {{ $coach->title ?: $card['subtitle'] }}
          </p>
        </div>
      </div>

      <div class="shrink-0">
        @include('coaches::partials.coach-card-actions', ['coach' => $coach])
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-1.5">
      <x-coaches::status-badge :status="$card['status']" />
      @foreach ($coach->teams as $team)
        <span class="rounded-full border border-line bg-surface-muted px-2.5 py-0.5 text-[11.5px] font-medium text-content-secondary">
          {{ $team->name }}
        </span>
      @endforeach
      @if ($card['hasPrivate'])
        <span class="rounded-full border border-brand-border bg-brand-soft px-2.5 py-0.5 text-[11.5px] font-semibold text-brand-deep">
          {{ __('coaches::messages.private_chip') }}
        </span>
      @endif
    </div>

    <div class="mt-auto grid {{ $metricCols }} divide-x divide-divider rtl:divide-x-reverse rounded-control border border-divider bg-surface-muted/40">
      @foreach ($card['metrics'] as $metric)
        @if ($metric['url'] !== null)
          <a
            href="{{ $metric['url'] }}"
            class="px-2 py-2.5 text-center transition hover:bg-brand-soft/40"
          >
            <p class="font-heading text-[17px] font-extrabold leading-tight text-content">{{ $metric['value'] }}</p>
            <p class="mt-1 text-[11px] leading-tight text-content-muted">{{ __($metric['labelKey']) }}</p>
          </a>
        @else
          <div class="px-2 py-2.5 text-center">
            <p class="font-heading text-[17px] font-extrabold leading-tight text-content">{{ $metric['value'] }}</p>
            <p class="mt-1 text-[11px] leading-tight text-content-muted">{{ __($metric['labelKey']) }}</p>
          </div>
        @endif
      @endforeach
    </div>
  </div>

  <div class="flex items-center justify-between border-t border-divider bg-surface-muted/30 px-5 py-3 text-[12.5px]">
    <a href="tel:{{ $normalizedPhone }}" dir="ltr" class="inline-flex items-center gap-1.5 font-medium text-content-secondary hover:text-brand">
      <x-lucide-phone class="size-3.5 text-content-muted" />
      <span>{{ PhoneNumber::format($coach->phone) }}</span>
    </a>

    @if ($coach->user !== null)
      <span dir="ltr" class="text-[12px] text-content-muted">{{ '@' . $coach->user->username }}</span>
    @endif
  </div>
</x-ui::card>
