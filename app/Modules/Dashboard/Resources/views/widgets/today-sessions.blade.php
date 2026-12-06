@use('App\Modules\Training\Enums\ScheduleEntryKind')
@use('App\Modules\Training\Enums\SessionTimeStatus')

<x-ui::card>
  <x-slot:header>
    <x-ui::section-title :title="__('dashboard::messages.sessions.title')">
      <x-slot:actions>
        <a href="{{ route('schedule.index') }}" class="inline-flex items-center gap-1 text-[13px] font-semibold text-brand hover:underline">
          <span>{{ __('dashboard::messages.sessions.link') }}</span>
          <x-lucide-chevron-right class="size-4 rtl-flip" />
        </a>
      </x-slot:actions>
    </x-ui::section-title>
  </x-slot:header>

  @if ($sessions->isEmpty())
    <p class="py-10 text-center text-[13.5px] text-content-muted">
      {{ __('dashboard::messages.sessions.empty') }}
    </p>
  @else
    <div class="divide-y divide-divider">
      @foreach ($sessions as $row)
        @php
          $entry = $row['entry'];
          $status = $row['status'];
          $badgeVariant = match ($status) {
            SessionTimeStatus::Ongoing => 'red',
            SessionTimeStatus::Next => 'dark',
            default => 'neutral',
          };
        @endphp

        <div @class([
          'flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0',
          'opacity-60' => $status === SessionTimeStatus::Finished,
        ])>
          <div class="min-w-0 space-y-0.5">
            <div class="flex items-center gap-2">
              <p class="truncate text-[14px] font-semibold text-content">{{ $entry->title }}</p>
              @if ($entry->kind === ScheduleEntryKind::Match)
                <x-ui::badge variant="soft-red">{{ __($entry->kind->labelKey()) }}</x-ui::badge>
              @endif
            </div>
            <p class="truncate text-[12.5px] text-content-muted">
              {{ $entry->startsAt->format('H:i') }} - {{ $entry->endsAt->format('H:i') }}
              @if ($entry->subtitle() !== '')
                · {{ $entry->subtitle() }}
              @endif
            </p>
          </div>

          <x-ui::badge :variant="$badgeVariant">
            {{ __("dashboard::messages.sessions.statuses.{$status->value}") }}
          </x-ui::badge>
        </div>
      @endforeach
    </div>
  @endif
</x-ui::card>
