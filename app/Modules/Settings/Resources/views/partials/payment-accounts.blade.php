<div class="rounded-card border border-line bg-surface p-6 space-y-5">
  <div class="flex items-center justify-between gap-3">
    <div>
      <h2 class="text-base font-bold text-content">{{ __('settings::messages.sections.payment_accounts') }}</h2>
      <p class="mt-0.5 text-xs text-content-muted">{{ __('settings::messages.sections.payment_accounts_hint') }}</p>
    </div>
    @if ($editingAccount)
      <a href="{{ route('settings.index') }}" class="text-xs font-medium text-brand hover:underline">{{ __('settings::messages.cancel_edit') }}</a>
    @endif
  </div>

  <div class="space-y-2">
    @forelse ($paymentAccounts as $acc)
      <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line px-3.5 py-2.5 text-xs">
        <div class="flex items-center gap-3 min-w-0">
          <x-ui::badge variant="{{ $acc->is_active ? 'success' : 'neutral' }}">{{ __($acc->type->labelKey()) }}</x-ui::badge>
          <div class="min-w-0">
            <div class="font-semibold text-content truncate">{{ $acc->provider_label }} — {{ $acc->account_name }}</div>
            <div class="text-content-muted font-mono" dir="ltr">{{ $acc->account_identifier }}</div>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
          <form method="POST" action="{{ route('settings.payment-accounts.move', $acc) }}">@csrf<input type="hidden" name="direction" value="up" /><x-ui::button type="submit" size="xs" variant="secondary">↑</x-ui::button></form>
          <form method="POST" action="{{ route('settings.payment-accounts.move', $acc) }}">@csrf<input type="hidden" name="direction" value="down" /><x-ui::button type="submit" size="xs" variant="secondary">↓</x-ui::button></form>
          <a href="{{ route('settings.index', ['edit_account' => $acc->id]) }}" class="rounded-lg border border-line px-2.5 py-1 font-medium text-content-secondary hover:bg-surface-muted">{{ __('settings::messages.edit') }}</a>
          <form method="POST" action="{{ route('settings.payment-accounts.toggle', $acc) }}">@csrf<x-ui::button type="submit" size="xs" variant="secondary">{{ $acc->is_active ? __('settings::messages.deactivate') : __('settings::messages.activate') }}</x-ui::button></form>
          <form method="POST" action="{{ route('settings.payment-accounts.destroy', $acc) }}">@csrf @method('DELETE')<x-ui::button type="submit" size="xs" variant="danger-outline">{{ __('settings::messages.delete') }}</x-ui::button></form>
        </div>
      </div>
    @empty
      <p class="text-xs text-content-muted">{{ __('settings::messages.no_payment_accounts') }}</p>
    @endforelse
  </div>

  <form method="POST" action="{{ $editingAccount ? route('settings.payment-accounts.update', $editingAccount) : route('settings.payment-accounts.store') }}" enctype="multipart/form-data" class="border-t border-divider pt-4 space-y-3">
    @csrf
    @if ($editingAccount) @method('PUT') @endif
    <div class="grid gap-3 sm:grid-cols-2">
      <x-ui::field :label="__('settings::messages.fields.account_type')" name="type">
        <select name="type" class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-content">
          @foreach ($accountTypes as $type)
            <option value="{{ $type->value }}" @selected(old('type', $editingAccount?->type->value) === $type->value)>{{ __($type->labelKey()) }}</option>
          @endforeach
        </select>
      </x-ui::field>
      @if ($isOwner)
        <x-ui::field :label="__('settings::messages.fields.branch_scope')" name="branch_id">
          <select name="branch_id" class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-content">
            <option value="">{{ __('settings::messages.all_branches') }}</option>
            @foreach ($branches as $b)
              <option value="{{ $b->id }}" @selected((string) old('branch_id', $editingAccount?->branch_id) === (string) $b->id)>{{ $b->name }}</option>
            @endforeach
          </select>
        </x-ui::field>
      @endif
      <x-ui::field :label="__('settings::messages.fields.provider_label')" name="provider_label">
        <x-ui::input name="provider_label" :value="old('provider_label', $editingAccount?->provider_label ?? '')" required />
      </x-ui::field>
      <x-ui::field :label="__('settings::messages.fields.account_name')" name="account_name">
        <x-ui::input name="account_name" :value="old('account_name', $editingAccount?->account_name ?? '')" required />
      </x-ui::field>
      <x-ui::field :label="__('settings::messages.fields.account_identifier')" name="account_identifier">
        <x-ui::input name="account_identifier" :value="old('account_identifier', $editingAccount?->account_identifier ?? '')" dir="ltr" required />
      </x-ui::field>
      <x-ui::field :label="__('settings::messages.fields.qr_image')" name="qr_image">
        <input type="file" name="qr_image" accept="image/jpeg,image/png,image/webp" class="w-full rounded-control border border-line bg-surface px-3 py-1.5 text-xs text-content" />
      </x-ui::field>
      <x-ui::field :label="__('settings::messages.fields.instructions_ar')" name="instructions_ar">
        <x-ui::input name="instructions_ar" :value="old('instructions_ar', $editingAccount?->instructions_ar ?? '')" />
      </x-ui::field>
      <x-ui::field :label="__('settings::messages.fields.instructions_en')" name="instructions_en">
        <x-ui::input name="instructions_en" :value="old('instructions_en', $editingAccount?->instructions_en ?? '')" />
      </x-ui::field>
    </div>
    <div class="flex items-center justify-between">
      <label class="flex items-center gap-2 text-xs text-content-secondary">
        <input type="checkbox" name="show_in_app" value="1" @checked(old('show_in_app', $editingAccount?->show_in_app ?? true)) class="rounded" />
        <span>{{ __('settings::messages.fields.show_in_app') }}</span>
      </label>
      <x-ui::button type="submit">{{ $editingAccount ? __('settings::messages.save_account') : __('settings::messages.add_account') }}</x-ui::button>
    </div>
  </form>
</div>
