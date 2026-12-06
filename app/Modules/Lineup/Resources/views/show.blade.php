@use('App\Modules\Lineup\Enums\Formation')
@use('App\Modules\Training\Enums\LineupStatus')

<x-layout::app :title="__('lineup::messages.title')">
  @include('lineup::partials.header-bar', ['fixture' => $fixture, 'upcomingFixtures' => $upcomingFixtures])

  @if ($isLocked)
    <x-ui::alert variant="warning" class="mb-6">{{ __('lineup::messages.locked_banner') }}</x-ui::alert>
  @endif

  @if ($errors->any())
    <x-ui::alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui::alert>
  @endif

  <div
    x-data="lineupEditor(@js($initialState), @js($layouts), {{ $isLocked ? 'true' : 'false' }})"
    class="grid grid-cols-1 gap-6 xl:grid-cols-12"
  >
    <div class="space-y-4 xl:col-span-8">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex items-center gap-1 rounded-control border border-line bg-surface-muted p-1">
          @foreach (Formation::cases() as $case)
            <button
              type="button"
              x-on:click="setFormation('{{ $case->value }}')"
              :class="formation === '{{ $case->value }}' ? 'bg-segment-thumb text-content shadow-xs' : 'text-content-muted hover:text-content'"
              class="rounded-control px-3 py-1.5 text-[13px] font-semibold transition"
              dir="ltr"
            >
              {{ $case->value }}
            </button>
          @endforeach
        </div>

        @if (! $isLocked)
          <form method="POST" action="{{ route('lineup.update', $fixture) }}" id="lineup-save-form" class="flex flex-wrap items-center gap-2">
            @csrf
            @method('PUT')
            <input type="hidden" name="lineup_version" value="{{ $fixture->lineup_version }}">
            <input type="hidden" name="formation" :value="formation">
            <input type="hidden" name="slots" :value="JSON.stringify(slots)">
            <input type="hidden" name="bench" :value="JSON.stringify(bench)">

            @if ($fixture->lineup_status === LineupStatus::Published)
              <x-ui::button type="button" variant="outline" x-on:click="$dispatch('open-modal', 'confirm-unpublish')">
                {{ __('lineup::messages.save_draft') }}
              </x-ui::button>
            @else
              <x-ui::button type="submit" name="intent" value="draft" variant="outline">
                {{ __('lineup::messages.save_draft') }}
              </x-ui::button>
            @endif

            <x-ui::button type="submit" name="intent" value="publish" variant="primary">
              {{ __('lineup::messages.publish') }}
            </x-ui::button>
          </form>
        @endif
      </div>

      <x-lineup::pitch />
    </div>

    <div class="space-y-4 xl:col-span-4">
      @include('lineup::partials.bench-and-unavailable', ['unavailable' => $unavailable, 'isLocked' => $isLocked])
      @include('lineup::partials.info-card')
    </div>
  </div>

  @if (! $isLocked && $fixture->lineup_status === LineupStatus::Published)
    <x-ui::modal name="confirm-unpublish" :title="__('lineup::messages.confirm_unpublish_title')">
      <p>{{ __('lineup::messages.confirm_unpublish_body') }}</p>
      <x-slot:footer>
        <x-ui::button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-unpublish')">{{ __('shared::ui.cancel') }}</x-ui::button>
        <x-ui::button type="submit" form="lineup-save-form" name="intent" value="draft" variant="primary">
          {{ __('lineup::messages.save_draft') }}
        </x-ui::button>
      </x-slot:footer>
    </x-ui::modal>
  @endif
</x-layout::app>
