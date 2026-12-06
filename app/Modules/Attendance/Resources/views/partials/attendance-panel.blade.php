@use('App\Modules\Attendance\Enums\AttendanceStatus')
@use('App\Modules\Shared\Support\Format')
@props(['panel'])

<x-ui::card>
  @if ($panel === null)
    <p class="py-10 text-center text-[13.5px] text-content-muted">{{ __('attendance::messages.panel.empty') }}</p>
  @else
    <div class="mb-4 space-y-1 border-b border-divider pb-3">
      <h2 class="font-heading text-[16px] font-extrabold text-content">
        {{ __('attendance::messages.panel.title', [
          'title' => $panel['title'],
          'day' => Format::date($panel['startsAt'], 'l'),
          'time' => $panel['startsAt']->format('H:i'),
        ]) }}
      </h2>

      @if ($panel['sheet'] !== null)
        @php($sheet = $panel['sheet'])
        <p class="text-[12.5px] text-content-muted">
          {{ __('attendance::messages.panel.recorded_meta', [
            'name' => $sheet->editor?->name ?? $sheet->recorder->name,
            'time' => Format::date($sheet->edited_at ?? $sheet->recorded_at, 'g:i A'),
          ]) }}
        </p>
      @else
        <p class="text-[12.5px] text-content-muted">{{ __('attendance::messages.panel.never_recorded') }}</p>
      @endif
    </div>

    @if (! $panel['isRecordable'])
      <x-ui::alert variant="warning">
        {{ $panel['isCancelled'] ? __('attendance::messages.panel.readonly_cancelled') : __('attendance::messages.panel.readonly_upcoming') }}
      </x-ui::alert>
    @elseif ($panel['rows']->isEmpty())
      <p class="py-6 text-center text-[13px] text-content-muted">{{ __('attendance::messages.panel.no_players') }}</p>
    @else
      <form method="POST" action="{{ route('attendance.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="entry" value="{{ $panel['ref']->key() }}">
        @if ($panel['sheet'] !== null)
          <input type="hidden" name="version" value="{{ $panel['sheet']->version }}">
        @endif

        <div class="divide-y divide-divider">
          @foreach ($panel['rows'] as $row)
            <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
              <span class="text-[13.5px] font-semibold text-content">
                @if ($row['jersey'] !== null)
                  <span class="me-1 text-content-muted">#{{ $row['jersey'] }}</span>
                @endif
                {{ $row['name'] }}
              </span>

              <div class="inline-flex items-center gap-1 rounded-control border border-line bg-surface-muted p-0.5">
                @foreach (AttendanceStatus::cases() as $status)
                  <label class="cursor-pointer">
                    <input
                      type="radio"
                      name="statuses[{{ $row['playerId'] }}]"
                      value="{{ $status->value }}"
                      @checked($row['status'] === $status)
                      class="peer sr-only"
                    >
                    <span class="block rounded-control px-2.5 py-1 text-[12px] font-semibold text-content-muted transition peer-checked:bg-segment-thumb peer-checked:text-content peer-checked:shadow-xs">
                      {{ __($status->labelKey()) }}
                    </span>
                  </label>
                @endforeach
              </div>
            </div>
          @endforeach
        </div>

        <p class="text-[12px] leading-relaxed text-content-muted">{{ __('attendance::messages.panel.note') }}</p>

        <div class="flex justify-end">
          <x-ui::button type="submit" variant="primary">{{ __('attendance::messages.save_changes') }}</x-ui::button>
        </div>
      </form>
    @endif
  @endif
</x-ui::card>
