<template x-if="editUser">
  <div @click.self="editUser = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-lg rounded-2xl border border-line bg-surface p-6 shadow-xl">
      <h2 class="mb-4 text-lg font-bold text-content">{{ __('access::messages.edit_user') }}</h2>
      <form method="POST" :action="'{{ url('/users') }}/' + editUser.id" class="space-y-4">
        @csrf
        @method('PATCH')
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.name') }}</label>
            <input type="text" name="name" x-model="editUser.name" required class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm text-content" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.username') }}</label>
            <input type="text" name="username" x-model="editUser.username" required class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm text-content" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.job_title') }}</label>
            <input type="text" name="job_title" x-model="editUser.job_title" class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm text-content" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.phone') }}</label>
            <input type="text" name="phone" x-model="editUser.phone" class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm text-content" />
          </div>
          <div class="sm:col-span-2" x-show="!editUser.is_owner">
            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('access::messages.fields.branch') }}</label>
            <select name="branch_id" x-model="editUser.branch_id" class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm text-content">
              @foreach ($branches as $branch)
                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <x-ui::button type="button" variant="ghost" @click="editUser = null">{{ __('access::messages.actions.cancel') }}</x-ui::button>
          <x-ui::button type="submit">{{ __('access::messages.actions.save') }}</x-ui::button>
        </div>
      </form>
    </div>
  </div>
</template>

<template x-if="pagesUser">
  <div @click.self="pagesUser = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-line bg-surface p-6 shadow-xl">
    <h2 class="mb-4 text-lg font-bold text-content">{{ __('access::messages.edit_pages') }} — <span x-text="pagesUser?.name"></span></h2>
    <form method="POST" :action="'{{ url('/users') }}/' + pagesUser?.id + '/pages'" class="space-y-4">
      @csrf
      @method('PUT')
      <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium text-content-secondary">{{ __('access::messages.fields.template') }}:</span>
        @foreach ($templates as $tpl)
          <button type="button" @click="pagesUser.pages = templates['{{ $tpl->value }}'].filter(p => grantable.includes(p))"
            class="rounded-full border border-line px-3 py-1 text-xs font-medium hover:bg-surface-muted">
            {{ $tpl->label() }}
          </button>
        @endforeach
      </div>
      <div class="grid gap-4 md:grid-cols-3">
        <div class="grid grid-cols-2 gap-2 md:col-span-2">
          @foreach ($allPages as $page)
            @php $canGrant = in_array($page->value, $grantablePages, true); @endphp
            <label class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-xs {{ $canGrant ? 'cursor-pointer' : 'opacity-45' }}">
              <input type="checkbox" name="pages[]" value="{{ $page->value }}" x-model="pagesUser.pages" @disabled(! $canGrant) class="rounded" />
              <span>{{ __($page->labelKey()) }}</span>
            </label>
          @endforeach
        </div>
        <div class="rounded-xl border border-line bg-surface-muted p-3">
          <div class="mb-2 text-xs font-semibold text-content-secondary">{{ __('access::messages.sidebar_preview') }}</div>
          <ul class="space-y-1 text-xs text-content">
            <template x-for="key in (pagesUser?.pages ?? [])" :key="key">
              <li class="rounded bg-surface px-2 py-1" x-text="pageMeta[key]?.label ?? key"></li>
            </template>
          </ul>
        </div>
      </div>
      <div class="flex justify-end gap-2">
        <x-ui::button type="button" variant="ghost" @click="pagesUser = null">{{ __('access::messages.actions.cancel') }}</x-ui::button>
        <x-ui::button type="submit">{{ __('access::messages.actions.save') }}</x-ui::button>
      </div>
    </form>
  </div>
  </div>
</template>
