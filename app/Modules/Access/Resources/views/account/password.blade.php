<x-layout::app :title="__('access::messages.change_password')">
  <div class="mx-auto max-w-md space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-content">{{ __('access::messages.change_password') }}</h1>
      @if ($forced)
        <p class="mt-1 text-sm text-amber-600">{{ __('access::messages.change_password_forced') }}</p>
      @endif
    </div>

    @if ($errors->any())
      <x-ui::alert variant="danger-outline">{{ $errors->first() }}</x-ui::alert>
    @endif

    <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4 rounded-xl border border-line bg-surface p-6">
      @csrf
      @method('PUT')

      @if (! $forced)
        <div>
          <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.current_password') }}</label>
          <x-ui::input type="password" name="current_password" required />
        </div>
      @endif

      <div>
        <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.new_password') }}</label>
        <x-ui::input type="password" name="password" required minlength="8" />
      </div>

      <div>
        <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.confirm_password') }}</label>
        <x-ui::input type="password" name="password_confirmation" required minlength="8" />
      </div>

      <x-ui::button type="submit" class="w-full justify-center">
        {{ __('access::messages.actions.update_password') }}
      </x-ui::button>
    </form>
  </div>
</x-layout::app>
