<div class="space-y-4">
  <div class="flex flex-wrap items-center gap-2">
    @foreach (['all', 'active', 'pending', 'late', 'kit_pending'] as $pillKey)
      @php
        $pillUrl = route('players.index', array_merge(request()->except('page'), ['status' => $pillKey]));
      @endphp
      <x-ui::pill-filter
        :href="$pillUrl"
        :active="$filters->status === $pillKey"
        :count="\App\Modules\Shared\Support\Format::number($counts[$pillKey])"
      >
        {{ __("players::messages.pills.{$pillKey}") }}
      </x-ui::pill-filter>
    @endforeach
  </div>

  <x-ui::card>
    <form method="GET" action="{{ route('players.index') }}" class="flex flex-wrap items-center gap-3">
      <input type="hidden" name="status" value="{{ $filters->status }}">
      @if ($filters->sort !== 'default')
        <input type="hidden" name="sort" value="{{ $filters->sort }}">
        <input type="hidden" name="direction" value="{{ $filters->direction }}">
      @endif

      <div class="min-w-[240px] flex-1">
        <x-ui::input
          name="search"
          type="search"
          :value="$filters->search"
          :placeholder="__('players::messages.filters.search_placeholder')"
        />
      </div>

      <div class="w-36">
        <x-ui::select
          name="age"
          :placeholder="__('players::messages.filters.all_ages')"
          :selected="$filters->age"
          onchange="this.form.submit()"
        >
          @foreach ($ages as $ageOption)
            <option value="{{ $ageOption }}" @selected($filters->age === $ageOption)>
              {{ \App\Modules\Players\Support\PlayerAge::label($ageOption) }}
            </option>
          @endforeach
        </x-ui::select>
      </div>

      <div class="w-44">
        <x-ui::select
          name="team_id"
          :placeholder="__('players::messages.filters.all_teams')"
          :selected="$filters->teamId"
          onchange="this.form.submit()"
        >
          @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected($filters->teamId === $team->id)>
              {{ $team->name }}
            </option>
          @endforeach
        </x-ui::select>
      </div>

      <div class="w-44">
        <x-ui::select
          name="coach_id"
          :placeholder="__('players::messages.filters.all_coaches')"
          :selected="$filters->coachId"
          onchange="this.form.submit()"
        >
          @foreach ($coaches as $coach)
            <option value="{{ $coach->id }}" @selected($filters->coachId === $coach->id)>
              {{ $coach->name }}
            </option>
          @endforeach
        </x-ui::select>
      </div>

      <div class="w-40">
        <x-ui::select name="kit" onchange="this.form.submit()">
          <option value="all" @selected($filters->kit === 'all')>{{ __('players::messages.filters.kit_all') }}</option>
          <option value="received" @selected($filters->kit === 'received')>{{ __('players::messages.kit.received') }}</option>
          <option value="not_received" @selected($filters->kit === 'not_received')>{{ __('players::messages.kit.not_received') }}</option>
        </x-ui::select>
      </div>

      @if ($filters->hasActiveSecondaryFilters())
        <x-ui::button :href="route('players.index', ['status' => $filters->status])" variant="ghost" size="sm">
          {{ __('players::messages.reset_filters') }}
        </x-ui::button>
      @endif
    </form>
  </x-ui::card>
</div>
