@props(['coach'])

<x-ui::dropdown align="end">
  <x-slot:trigger>
    <x-ui::icon-button variant="ghost" size="sm" :label="__('coaches::messages.edit_action')">
      <x-lucide-more-vertical class="size-4" />
    </x-ui::icon-button>
  </x-slot:trigger>

  <a
    href="{{ route('coaches.edit', $coach) }}"
    class="flex w-full items-center gap-2 rounded-control px-3 py-2 text-[13.5px] font-medium text-content hover:bg-surface-muted"
  >
    <x-lucide-pencil class="size-4 text-content-muted" />
    <span>{{ __('coaches::messages.edit_action') }}</span>
  </a>

  @if ($coach->user_id === null)
    <button
      type="button"
      x-on:click="$dispatch('open-create-account', { action: '{{ route('coaches.account.store', $coach) }}', name: '{{ addslashes($coach->name) }}' })"
      class="flex w-full items-center gap-2 rounded-control px-3 py-2 text-[13.5px] font-medium text-content hover:bg-surface-muted"
    >
      <x-lucide-user-plus class="size-4 text-content-muted" />
      <span>{{ __('coaches::messages.create_account_action') }}</span>
    </button>
  @else
    <form method="POST" action="{{ route('coaches.account.password', $coach) }}">
      @csrf
      <button
        type="submit"
        class="flex w-full items-center gap-2 rounded-control px-3 py-2 text-[13.5px] font-medium text-content hover:bg-surface-muted"
      >
        <x-lucide-key-round class="size-4 text-content-muted" />
        <span>{{ __('coaches::messages.reset_password_action') }}</span>
      </button>
    </form>
  @endif
</x-ui::dropdown>
