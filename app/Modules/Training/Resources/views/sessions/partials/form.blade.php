@use('App\Modules\Training\Enums\SessionType')
@props(['session' => null, 'prefillDate' => null, 'teams', 'coaches', 'pitches', 'players', 'defaultMinutes'])

@php
  $initialType = old('type', $session?->type->value ?? SessionType::Team->value);
  $teamCoaches = $teams->pluck('coach_id', 'id');
  $teamPitches = $teams->pluck('default_pitch_id', 'id');
  $dateVal = old('date', $session?->starts_at->toDateString() ?? $prefillDate ?? now()->toDateString());
  $timeVal = old('start_time', $session?->starts_at->format('H:i') ?? '17:00');
  $durationVal = old('duration_minutes', $session ? (int) $session->starts_at->diffInMinutes($session->ends_at) : $defaultMinutes);
@endphp

<x-ui::card>
  <div
    data-team-coaches="{{ json_encode($teamCoaches) }}"
    data-team-pitches="{{ json_encode($teamPitches) }}"
    x-data="{
      type: '{{ $initialType }}',
      teamCoaches: {},
      teamPitches: {},
      coachId: '{{ old('coach_id', $session?->coach_id ?? '') }}',
      pitchId: '{{ old('pitch_id', $session?->pitch_id ?? '') }}',
      init() {
        this.teamCoaches = JSON.parse(this.$el.dataset.teamCoaches || '{}');
        this.teamPitches = JSON.parse(this.$el.dataset.teamPitches || '{}');
      },
      onTeamChange(teamId) {
        if (this.teamCoaches[teamId]) this.coachId = String(this.teamCoaches[teamId]);
        if (this.teamPitches[teamId]) this.pitchId = String(this.teamPitches[teamId]);
      }
    }"
  >
  <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <x-ui::field :label="__('training::messages.sessions.fields.type')" name="type" required>
      <x-ui::select name="type" x-model="type">
        @foreach (SessionType::cases() as $case)
          <option value="{{ $case->value }}">{{ __("training::messages.sessions.types.{$case->value}") }}</option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <div x-show="type !== 'private'" x-cloak>
      <x-ui::field :label="__('training::messages.sessions.fields.team')" name="team_id">
        <x-ui::select name="team_id" x-on:change="onTeamChange($event.target.value)">
          <option value="">—</option>
          @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected((int) old('team_id', $session?->team_id) === $team->id)>
              {{ $team->name }}
            </option>
          @endforeach
        </x-ui::select>
      </x-ui::field>
    </div>

    <div x-show="type === 'private'" x-cloak>
      <x-ui::field :label="__('training::messages.sessions.fields.player')" name="player_id">
        <x-ui::select name="player_id">
          <option value="">—</option>
          @foreach ($players as $player)
            <option value="{{ $player->id }}" @selected((int) old('player_id', $session?->player_id) === $player->id)>
              {{ $player->name }}
            </option>
          @endforeach
        </x-ui::select>
      </x-ui::field>
    </div>

    <x-ui::field :label="__('training::messages.sessions.fields.coach')" name="coach_id" required>
      <x-ui::select name="coach_id" x-model="coachId" required>
        <option value="">—</option>
        @foreach ($coaches as $coach)
          <option value="{{ $coach->id }}">{{ $coach->name }}</option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('training::messages.sessions.fields.pitch')" name="pitch_id" required>
      <x-ui::select name="pitch_id" x-model="pitchId" required>
        <option value="">—</option>
        @foreach ($pitches as $pitch)
          <option value="{{ $pitch->id }}">{{ $pitch->name }}</option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('training::messages.sessions.fields.date')" name="date" required>
      <x-ui::input type="date" name="date" dir="ltr" :value="$dateVal" required />
    </x-ui::field>

    <x-ui::field :label="__('training::messages.sessions.fields.start_time')" name="start_time" required>
      <x-ui::input type="time" name="start_time" dir="ltr" :value="$timeVal" required />
    </x-ui::field>

    <x-ui::field :label="__('training::messages.sessions.fields.duration')" name="duration_minutes" required>
      <x-ui::input type="number" name="duration_minutes" dir="ltr" min="15" max="240" step="15" :value="$durationVal" required />
    </x-ui::field>

    @if ($session === null)
      <x-ui::field :label="__('training::messages.sessions.fields.repeat_weeks')" name="repeat_weeks">
        <x-ui::input type="number" name="repeat_weeks" dir="ltr" min="0" max="12" :value="old('repeat_weeks', 0)" />
      </x-ui::field>
    @endif
  </div>
  </div>
</x-ui::card>
