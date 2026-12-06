<x-layout::app :title="__('coaches::messages.title')">
  <x-ui::page-header
    :title="__('coaches::messages.title')"
    :subtitle="__('coaches::messages.subtitle', ['coaches' => $summary['coaches'], 'teams' => $summary['teams'], 'sessions' => $summary['sessionsThisWeek']])"
  >
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('teams.create')" variant="secondary">
        <x-lucide-plus class="size-4" />
        <span>{{ __('coaches::messages.new_team') }}</span>
      </x-ui::button>

      <x-ui::button tag="a" :href="route('coaches.create')" variant="primary">
        <x-lucide-plus class="size-4" />
        <span>{{ __('coaches::messages.add_coach') }}</span>
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @if ($cards->isEmpty())
    <x-ui::empty-state
      icon="user-cog"
      :title="__('coaches::messages.empty_coaches_title')"
      :description="__('coaches::messages.empty_coaches_description')"
    >
      <x-slot:actions>
        <x-ui::button tag="a" :href="route('coaches.create')" variant="primary">
          {{ __('coaches::messages.add_coach') }}
        </x-ui::button>
      </x-slot:actions>
    </x-ui::empty-state>
  @else
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
      @foreach ($cards as $card)
        @include('coaches::partials.coach-card', ['card' => $card])
      @endforeach
    </div>
  @endif

  <div class="mt-8 space-y-4">
    <x-ui::section-title :title="__('coaches::messages.sections.teams_heading')" />

    @if ($teams->isEmpty())
      <x-ui::empty-state
        icon="shield"
        :title="__('coaches::messages.empty_teams_title')"
        :description="__('coaches::messages.empty_teams_description')"
      >
        <x-slot:actions>
          <x-ui::button tag="a" :href="route('teams.create')" variant="primary">
            {{ __('coaches::messages.new_team') }}
          </x-ui::button>
        </x-slot:actions>
      </x-ui::empty-state>
    @else
      @include('coaches::partials.teams-table', ['teams' => $teams])
    @endif
  </div>

  @include('coaches::partials.password-modal')

  <div
    x-data="{ open: false, action: '', coachName: '' }"
    x-on:open-create-account.window="open = true; action = $event.detail.action; coachName = $event.detail.name"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    x-on:click.self="open = false"
  >
    <div class="w-full max-w-md rounded-card border border-line bg-surface ea-shadow-popover overflow-hidden">
      <div class="flex items-center justify-between border-b border-divider px-6 py-4">
        <h3 class="font-heading text-[18px] font-extrabold text-content">{{ __('coaches::messages.modals.create_account_title') }}</h3>
        <x-ui::icon-button variant="ghost" size="sm" :label="__('shared::ui.close')" x-on:click="open = false">
          <x-lucide-x class="size-4" />
        </x-ui::icon-button>
      </div>

      <form method="POST" :action="action" class="space-y-4 p-6">
        @csrf
        <p class="text-[13.5px] font-semibold text-content" x-text="coachName"></p>
        <x-ui::field :label="__('coaches::messages.fields.username')" name="username" required>
          <x-ui::input name="username" dir="ltr" required placeholder="coach.name" />
        </x-ui::field>
        <p class="text-[12px] text-content-muted">{{ __('coaches::messages.fields.username_hint') }}</p>
        <div class="flex justify-end gap-2 pt-2">
          <x-ui::button type="button" variant="secondary" x-on:click="open = false">{{ __('shared::ui.cancel') }}</x-ui::button>
          <x-ui::button type="submit" variant="primary">{{ __('coaches::messages.create_account_action') }}</x-ui::button>
        </div>
      </form>
    </div>
  </div>
</x-layout::app>
