<x-ui::modal name="suspend-player-modal" :title="__('players::profile.header.suspend_title')">
  <form method="POST" action="{{ route('players.suspend', $player) }}" class="space-y-4">
    @csrf
    <x-ui::field :label="__('players::profile.header.suspend_reason_label')" for="suspend-reason">
      <x-ui::textarea
        id="suspend-reason"
        name="reason"
        rows="3"
        :placeholder="__('players::profile.header.suspend_reason_placeholder')"
      />
    </x-ui::field>

    <div class="flex justify-end gap-2 pt-2">
      <x-ui::button variant="outline" x-on:click="$dispatch('close-modal', 'suspend-player-modal')">
        {{ __('shared::ui.cancel') }}
      </x-ui::button>
      <x-ui::button type="submit" variant="danger-outline">
        {{ __('players::profile.header.suspend') }}
      </x-ui::button>
    </div>
  </form>
</x-ui::modal>

@if (session('temporary_password'))
  <div
    x-data="{ open: true, copied: false, password: @js(session('temporary_password')) }"
    x-show="open"
    x-on:keydown.escape.window="open = false"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
  >
    <div class="w-full max-w-md rounded-card border border-line bg-surface ea-shadow-popover overflow-hidden">
      <div class="flex items-center justify-between border-b border-divider px-6 py-4">
        <h3 class="font-heading text-[19px] font-extrabold text-content">
          {{ __('players::profile.header.password_modal_title') }}
        </h3>
        <x-ui::icon-button variant="ghost" size="sm" label="{{ __('shared::ui.close') }}" x-on:click="open = false">
          <x-lucide-x class="size-4" />
        </x-ui::icon-button>
      </div>

      <div class="space-y-4 p-6">
        <p class="text-[13.5px] text-content-secondary">
          {{ __('players::profile.header.password_modal_hint', ['phone' => session('guardian_phone', $player->guardian->phone)]) }}
        </p>

        <div class="flex items-center justify-between gap-3 rounded-control border border-line-strong bg-surface-muted px-4 py-3">
          <code class="font-mono text-[18px] font-bold tracking-wider text-content select-all" x-text="password"></code>
          <x-ui::button
            type="button"
            variant="outline"
            size="sm"
            x-on:click="navigator.clipboard?.writeText(password); copied = true"
          >
            <span x-text="copied ? @js(__('players::profile.header.copied')) : @js(__('players::profile.header.copy'))"></span>
          </x-ui::button>
        </div>
      </div>

      <div class="flex justify-end border-t border-divider bg-surface-muted/40 px-6 py-4">
        <x-ui::button variant="primary" x-on:click="open = false">
          {{ __('shared::ui.close') }}
        </x-ui::button>
      </div>
    </div>
  </div>
@endif

<x-ui::modal name="mark-injured-modal" :title="__('players::profile.header.mark_injured')">
  <form method="POST" action="{{ route('players.injury.update', $player) }}" class="space-y-4">
    @csrf
    <x-ui::field :label="__('players::profile.header.injury_until')" for="injured-until" required>
      <x-ui::input id="injured-until" type="date" name="injured_until" dir="ltr" :value="now()->addDays(7)->toDateString()" required />
    </x-ui::field>

    <div class="flex justify-end gap-2 pt-2">
      <x-ui::button variant="outline" x-on:click="$dispatch('close-modal', 'mark-injured-modal')">
        {{ __('shared::ui.cancel') }}
      </x-ui::button>
      <x-ui::button type="submit" variant="primary">
        {{ __('shared::ui.save') }}
      </x-ui::button>
    </div>
  </form>
</x-ui::modal>
