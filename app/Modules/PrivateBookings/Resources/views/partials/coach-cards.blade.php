<div class="space-y-2">
  <label class="block text-xs font-semibold text-content-secondary">{{ __('private-bookings::messages.panel.choose_coach') }}</label>
  <div class="space-y-2 max-h-56 overflow-y-auto pe-1">
    @foreach ($coaches as $item)
      @php
        $coach = $item['coach'];
        $disabled = ! $item['available'];
        $checked = (int) old('coach_id', $selectedCoachId) === $coach->id;
      @endphp
      <label class="flex items-start gap-3 rounded-xl border p-3 text-xs transition {{ $disabled ? 'cursor-not-allowed border-divider bg-surface-muted opacity-60' : ($checked ? 'border-slate-900 bg-surface-muted' : 'cursor-pointer border-line hover:border-line-strong') }}">
        <input
          type="radio"
          name="coach_id"
          value="{{ $coach->id }}"
          @checked($checked)
          @disabled($disabled)
          class="mt-0.5 text-content focus:ring-slate-900"
        >
        <div class="min-w-0 flex-1">
          <div class="font-semibold text-content">{{ $coach->name }}</div>
          <div class="mt-0.5 text-content-muted">{{ $item['summary'] }}</div>
        </div>
      </label>
    @endforeach
  </div>
</div>
