@use('App\Modules\Shared\Support\Format')

<x-ui::card>
  <x-slot:header>
    <x-ui::section-title :title="__('attendance::messages.profile.title')" />
  </x-slot:header>

  <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="space-y-3">
      @if ($sessionsCount === 0)
        <p class="text-[13.5px] text-content-muted">{{ __('attendance::messages.profile.no_attendance') }}</p>
      @else
        <div class="grid grid-cols-2 gap-3">
          <div class="rounded-control border border-divider bg-surface-muted/60 p-3">
            <p class="font-heading text-[22px] font-extrabold text-content">{{ $rate !== null ? $rate.'%' : '—' }}</p>
            <p class="text-[12px] text-content-muted">{{ __('attendance::messages.profile.rate_label') }}</p>
          </div>
          <div class="rounded-control border border-divider bg-surface-muted/60 p-3">
            <p class="font-heading text-[22px] font-extrabold text-content">{{ $sessionsCount }}</p>
            <p class="text-[12px] text-content-muted">{{ __('attendance::messages.profile.sessions_label') }}</p>
          </div>
        </div>
      @endif
    </div>

    <div class="space-y-3">
      @if ($lastRating === null)
        <p class="text-[13.5px] text-content-muted">{{ __('attendance::messages.profile.no_rating') }}</p>
      @else
        <div class="flex items-center justify-between">
          <span class="text-[13px] font-semibold text-content-muted">{{ __('attendance::messages.profile.last_rating') }} ({{ Format::date($lastRating->period, 'F Y') }})</span>
          <x-ui::badge variant="dark">{{ $lastRating->average }}</x-ui::badge>
        </div>

        <div class="space-y-2">
          @foreach ($lastRating->scores as $scoreRow)
            @php($percent = (int) round(($scoreRow->score / max(1, $scoreRow->criterion->max_score)) * 100))
            <div class="space-y-1">
              <div class="flex justify-between text-[12px]">
                <span class="text-content-secondary">{{ $scoreRow->criterion->name }}</span>
                <span class="font-semibold text-content">{{ $scoreRow->score }} / {{ $scoreRow->criterion->max_score }}</span>
              </div>
              <x-ui::progress-bar :value="$percent" />
            </div>
          @endforeach
        </div>

        @if ($showNote && $lastRating->note)
          <p class="rounded-control border border-divider bg-surface-muted/60 p-2.5 text-[12.5px] text-content-secondary">
            {{ $lastRating->note }}
          </p>
        @endif
      @endif
    </div>
  </div>
</x-ui::card>
