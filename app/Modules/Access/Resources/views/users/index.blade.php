@php
  $templatesMap = [];
  foreach ($templates as $tpl) {
      $templatesMap[$tpl->value] = array_map(static fn ($p) => $p->value, $tpl->pages());
  }
  $pageMeta = [];
  foreach ($allPages as $p) {
      $pageMeta[$p->value] = [
          'label' => __($p->labelKey()),
          'group' => __($p->group()->labelKey()),
      ];
  }
@endphp

<x-layout::app :title="__('access::messages.title')">
  <div
    data-templates="{{ json_encode($templatesMap) }}"
    data-page-meta="{{ json_encode($pageMeta) }}"
    data-grantable="{{ json_encode($grantablePages) }}"
    x-data="{
      createOpen: false,
      editUser: null,
      pagesUser: null,
      activityUrl: null,
      activityHtml: '',
      templates: {},
      pageMeta: {},
      grantable: [],
      init() {
        this.templates = JSON.parse(this.$el.dataset.templates || '{}');
        this.pageMeta = JSON.parse(this.$el.dataset.pageMeta || '{}');
        this.grantable = JSON.parse(this.$el.dataset.grantable || '[]');
      },
      loadActivity(url) {
        this.activityUrl = url;
        fetch(url + '?partial=1').then(r => r.text()).then(html => { this.activityHtml = html; });
      }
    }"
    class="space-y-6"
  >
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-content">{{ __('access::messages.title') }}</h1>
        <p class="mt-1 text-sm text-content-secondary">{{ __('access::messages.subtitle') }}</p>
      </div>
      <x-ui::button type="button" @click="createOpen = true">
        <x-lucide-user-plus class="size-4" />
        <span>{{ __('access::messages.add_user') }}</span>
      </x-ui::button>
    </div>

    @if (session('status'))
      <x-ui::alert variant="success">{{ session('status') }}</x-ui::alert>
    @endif
    @if ($errors->any())
      <x-ui::alert variant="danger-outline">{{ $errors->first() }}</x-ui::alert>
    @endif

    <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-line bg-surface p-4">
      <div class="w-full min-w-0 sm:min-w-56 sm:flex-1">
        <x-ui::input name="search" :value="$filters['search'] ?? ''" :placeholder="__('access::messages.search_placeholder')" />
      </div>
      @if ($actor->is_owner)
        <select name="branch_id" class="h-10 rounded-lg border border-line bg-surface px-3 text-sm text-content">
          <option value="">{{ __('access::messages.all_branches') }}</option>
          @foreach ($branches as $branch)
            <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
          @endforeach
        </select>
      @endif
      <select name="status" class="h-10 rounded-lg border border-line bg-surface px-3 text-sm text-content">
        <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>{{ __('access::messages.all_statuses') }}</option>
        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('access::messages.active_badge') }}</option>
        <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>{{ __('access::messages.suspended_badge') }}</option>
      </select>
      <x-ui::button type="submit" variant="outline">{{ __('access::messages.actions.filter') }}</x-ui::button>
    </form>

    <div class="grid gap-6 lg:grid-cols-3">
      <div class="min-w-0 lg:col-span-2">
        @include('access::users.partials.table')
      </div>
      <div class="min-w-0 rounded-xl border border-line bg-surface p-4">
        <div class="mb-3 flex items-center justify-between">
          <h2 class="text-base font-semibold text-content">{{ __('access::messages.activity') }}</h2>
          <template x-if="activityUrl">
            <a :href="activityUrl" class="text-xs font-medium text-brand hover:underline">{{ __('access::messages.view_full_activity') }}</a>
          </template>
        </div>
        <div x-show="!activityUrl" class="py-8 text-center text-sm text-content-muted">
          {{ __('access::messages.activity') }}
        </div>
        <div x-show="activityUrl" x-html="activityHtml" class="space-y-2"></div>
      </div>
    </div>

    @include('access::users.partials.create-modal')
    @include('access::users.partials.edit-pages-modal')
    @include('access::users.partials.password-modal')
  </div>
</x-layout::app>
