<div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
  <div x-data="{ selectedPages: [] }" @click.outside="createOpen = false" class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-line bg-surface p-6 shadow-xl">
    <div class="mb-4 flex items-center justify-between">
      <h2 class="text-lg font-bold text-content">{{ __('access::messages.add_user') }}</h2>
      <button type="button" @click="createOpen = false" class="text-content-muted hover:text-content">&times;</button>
    </div>

    <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
      @csrf
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.name') }}</label>
          <x-ui::input name="name" required />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.username') }}</label>
          <x-ui::input name="username" required />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.job_title') }}</label>
          <x-ui::input name="job_title" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.phone') }}</label>
          <x-ui::input name="phone" />
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.branch') }}</label>
          <select name="branch_id" class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm text-content">
            @foreach ($branches as $branch)
              <option value="{{ $branch->id }}">{{ $branch->name }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div>
        <div class="mb-2 flex flex-wrap items-center gap-2">
          <span class="text-xs font-medium text-content-secondary">{{ __('access::messages.fields.template') }}:</span>
          @foreach ($templates as $tpl)
            <button type="button" @click="selectedPages = templates['{{ $tpl->value }}'].filter(p => grantable.includes(p))"
              class="rounded-full border border-line px-3 py-1 text-xs font-medium text-content hover:bg-surface-muted">
              {{ $tpl->label() }}
            </button>
          @endforeach
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          <div class="grid grid-cols-2 gap-2 md:col-span-2">
            @foreach ($allPages as $page)
              @php $canGrant = in_array($page->value, $grantablePages, true); @endphp
              <label class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-xs {{ $canGrant ? 'cursor-pointer' : 'opacity-45' }}">
                <input type="checkbox" name="pages[]" value="{{ $page->value }}" x-model="selectedPages" @disabled(! $canGrant) class="rounded" />
                <span>{{ __($page->labelKey()) }}</span>
              </label>
            @endforeach
          </div>

          <div class="rounded-xl border border-line bg-surface-muted p-3">
            <div class="mb-2 text-xs font-semibold text-content-secondary">{{ __('access::messages.sidebar_preview') }}</div>
            <ul class="space-y-1 text-xs text-content">
              <template x-for="key in selectedPages" :key="key">
                <li class="rounded bg-surface px-2 py-1" x-text="pageMeta[key]?.label ?? key"></li>
              </template>
            </ul>
          </div>
        </div>
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <x-ui::button type="button" variant="ghost" @click="createOpen = false">{{ __('access::messages.actions.cancel') }}</x-ui::button>
        <x-ui::button type="submit">{{ __('access::messages.actions.create') }}</x-ui::button>
      </div>
    </form>
  </div>
</div>
