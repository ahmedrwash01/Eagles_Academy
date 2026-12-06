@use('App\Modules\Shared\Support\Format')
@props(['days'])

<div class="grid grid-cols-1 gap-3 lg:grid-cols-7">
  @foreach ($days as $day)
    <div class="flex flex-col rounded-card border border-line bg-surface overflow-hidden">
      <div @class([
        'flex items-center justify-between border-b border-divider px-3.5 py-2.5',
        'bg-ink text-on-ink' => $day['isToday'],
        'bg-surface-muted/60 text-content' => ! $day['isToday'],
      ])>
        <div>
          <p class="font-heading text-[13px] font-extrabold">{{ Format::date($day['date'], 'l') }}</p>
          <p @class([
            'text-[11.5px]',
            'text-on-ink-soft' => $day['isToday'],
            'text-content-muted' => ! $day['isToday'],
          ])>
            {{ Format::date($day['date'], 'j M') }}
          </p>
        </div>

        <a
          href="{{ route('schedule.sessions.create', ['date' => $day['dateString']]) }}"
          @class([
            'inline-flex size-6 items-center justify-center rounded-full transition',
            'bg-ink-raised text-on-ink hover:bg-ink-surface' => $day['isToday'],
            'border border-line bg-surface text-content-muted hover:text-content' => ! $day['isToday'],
          ])
          title="{{ __('training::messages.add_session') }}"
        >
          <x-lucide-plus class="size-3.5" />
        </a>
      </div>

      <div class="flex flex-1 flex-col gap-2 p-2.5">
        @forelse ($day['entries'] as $entry)
          @php($isPast = $entry->endsAt->isPast())
          <a
            href="{{ $entry->editUrl }}"
            @class([
              'block rounded-control border px-2.5 py-2 transition hover:opacity-90',
              $entry->kind->cardClasses(),
              'opacity-50' => $isPast,
            ])
          >
            <p class="text-[11px] font-semibold opacity-80" dir="ltr">
              {{ $entry->startsAt->format('H:i') }} – {{ $entry->endsAt->format('H:i') }}
            </p>
            <p class="mt-0.5 truncate text-[12.5px] font-bold">{{ $entry->title }}</p>
            @if ($entry->subtitle() !== '')
              <p class="mt-0.5 truncate text-[11px] opacity-75">{{ $entry->subtitle() }}</p>
            @endif
          </a>
        @empty
          <p class="py-6 text-center text-[12px] text-content-hint">{{ __('training::messages.empty_day') }}</p>
        @endforelse
      </div>
    </div>
  @endforeach
</div>
