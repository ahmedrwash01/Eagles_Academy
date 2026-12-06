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
        <div class="flex flex-wrap items-center gap-2">
          <div class="inline-flex flex-wrap items-center gap-1 rounded-control border border-line bg-surface-muted p-1">
            @foreach ($formations as $f)
              <button
                type="button"
                x-on:click="setFormation('{{ $f['name'] }}')"
                :class="formation === '{{ $f['name'] }}' ? 'bg-segment-thumb text-content shadow-xs' : 'text-content-muted hover:text-content'"
                class="rounded-control px-3 py-1.5 text-[13px] font-semibold transition cursor-pointer"
                dir="ltr"
              >
                {{ $f['name'] }}
              </button>
            @endforeach
          </div>

          @if (! $isLocked)
            <button
              type="button"
              x-on:click="$dispatch('open-modal', 'manage-formations')"
              class="inline-flex items-center gap-1.5 rounded-control border border-dashed border-line-strong bg-surface px-3 py-1.5 text-[12.5px] font-semibold text-content transition hover:border-brand hover:text-brand cursor-pointer"
            >
              <x-lucide-plus class="size-3.5" />
              <span>{{ __('lineup::messages.add_formation') }}</span>
            </button>
          @endif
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

  @if (! $isLocked)
    <div @if ($errors->has('pattern')) x-data x-init="$nextTick(() => $dispatch('open-modal', 'manage-formations'))" @endif>
    <x-ui::modal name="manage-formations" :title="__('lineup::messages.manage_formations')">
      <div class="space-y-5">
        <form method="POST" action="{{ route('lineup.formations.store') }}" class="space-y-3">
          @csrf
          <x-ui::field :label="__('lineup::messages.formation_pattern')" for="formation-pattern" :error="$errors->first('pattern')" required>
            <div class="flex items-center gap-2">
              <x-ui::input
                id="formation-pattern"
                name="pattern"
                type="text"
                :value="old('pattern')"
                :invalid="$errors->has('pattern')"
                placeholder="5-3-2"
                dir="ltr"
                required
              />
              <x-ui::button type="submit" variant="primary" class="shrink-0">
                {{ __('lineup::messages.add_formation') }}
              </x-ui::button>
            </div>
          </x-ui::field>
          <p class="text-[12px] text-content-muted leading-relaxed">
            {{ __('lineup::messages.formation_hint') }}
          </p>
        </form>

        <div class="divide-y divide-divider rounded-control border border-line bg-surface-muted/50 px-3">
          @foreach ($formations as $f)
            <div class="flex items-center justify-between gap-2 py-2.5">
              <span class="font-heading text-[14px] font-bold text-content" dir="ltr">{{ $f['name'] }}</span>
              @if ($f['id'] !== null && count($formations) > 1)
                <form method="POST" action="{{ route('lineup.formations.destroy', $f['id']) }}">
                  @csrf
                  @method('DELETE')
                  <button
                    type="submit"
                    class="rounded-control px-2.5 py-1 text-[12px] font-semibold text-brand transition hover:bg-brand-soft cursor-pointer"
                  >
                    {{ __('shared::ui.delete') }}
                  </button>
                </form>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </x-ui::modal>
    </div>
  @endif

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
