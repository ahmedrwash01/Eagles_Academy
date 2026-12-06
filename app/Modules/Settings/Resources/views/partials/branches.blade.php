<div class="space-y-4 rounded-xl border border-line bg-surface p-6">
  <h2 class="text-lg font-bold text-content">{{ __('settings::messages.branches_card') }}</h2>

  <div class="space-y-2">
    @foreach ($branches as $branch)
      <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line px-3 py-2 text-sm">
        <div>
          <span class="font-medium text-content">{{ $branch->name_ar }} / {{ $branch->name_en }}</span>
          @if ($branch->phone)
            <span class="ms-2 text-xs text-content-muted">{{ $branch->phone }}</span>
          @endif
        </div>
        <div class="flex items-center gap-2">
          <x-ui::badge :variant="$branch->is_active ? 'success' : 'danger'">
            {{ $branch->is_active ? __('settings::messages.branch_active') : __('settings::messages.branch_inactive') }}
          </x-ui::badge>
          <form method="POST" action="{{ route('settings.branches.toggle', $branch) }}">
            @csrf
            <x-ui::button type="submit" size="sm" variant="outline">{{ __('settings::messages.toggle_branch') }}</x-ui::button>
          </form>
        </div>
      </div>
    @endforeach
  </div>

  <form method="POST" action="{{ route('settings.branches.store') }}" class="grid gap-3 border-t border-line pt-4 sm:grid-cols-2">
    @csrf
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.branch_name_ar') }}</label>
      <x-ui::input name="name_ar" required />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.branch_name_en') }}</label>
      <x-ui::input name="name_en" required />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.branch_phone') }}</label>
      <x-ui::input name="phone" />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.branch_sort_order') }}</label>
      <x-ui::input type="number" name="sort_order" value="0" min="0" />
    </div>
    <div class="flex justify-end sm:col-span-2">
      <x-ui::button type="submit" variant="outline">{{ __('settings::messages.add_branch') }}</x-ui::button>
    </div>
  </form>
</div>
