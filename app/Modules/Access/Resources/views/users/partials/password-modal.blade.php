@if (session('one_time_password'))
  <div x-data="{ open: true, copied: false }" x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-6 shadow-xl">
      <h2 class="text-lg font-bold text-content">{{ __('access::messages.password_modal.title') }}</h2>
      <p class="mt-2 text-sm text-content-secondary">
        {{ __('access::messages.password_modal.description', [
            'name' => session('one_time_password_user'),
            'username' => session('one_time_password_username'),
        ]) }}
      </p>
      <div class="mt-4 flex items-center justify-between gap-2 rounded-xl border border-line bg-surface-muted px-4 py-3 font-mono text-base font-bold text-content">
        <span dir="ltr">{{ session('one_time_password') }}</span>
        <x-ui::button type="button" size="sm" variant="outline" @click="navigator.clipboard?.writeText('{{ session('one_time_password') }}'); copied = true">
          <span x-text="copied ? '{{ __('access::messages.actions.copied') }}' : '{{ __('access::messages.actions.copy') }}'"></span>
        </x-ui::button>
      </div>
      <div class="mt-4 flex justify-end">
        <x-ui::button type="button" @click="open = false">{{ __('access::messages.actions.close') }}</x-ui::button>
      </div>
    </div>
  </div>
@endif
