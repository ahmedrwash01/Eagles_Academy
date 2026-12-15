<div class="overflow-x-auto rounded-xl border border-line bg-surface">
  <table class="w-full text-start text-sm">
    <thead class="border-b border-line bg-surface-muted text-xs text-content-secondary">
      <tr>
        <th class="px-4 py-3 text-start">{{ __('access::messages.fields.name') }}</th>
        <th class="px-4 py-3 text-start">{{ __('access::messages.fields.branch') }}</th>
        <th class="px-4 py-3 text-start">{{ __('access::messages.fields.pages') }}</th>
        <th class="px-4 py-3 text-start">{{ __('access::messages.fields.status') }}</th>
        <th class="px-4 py-3 text-end"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-border-default">
      @forelse ($users as $user)
        @php
          $userPayload = [
              'id' => $user->id,
              'name' => $user->name,
              'username' => $user->username,
              'job_title' => $user->job_title,
              'phone' => $user->phone,
              'branch_id' => $user->branch_id,
              'is_owner' => $user->is_owner,
              'pages' => $user->pageAccesses->pluck('page')->map(static fn ($p) => $p->value)->values()->all(),
          ];
        @endphp
        <tr>
          <td class="px-4 py-3">
            <div class="font-medium text-content">
              {{ $user->name }}
              @if ($user->is_owner)
                <x-ui::badge variant="brand">{{ __('access::messages.owner_badge') }}</x-ui::badge>
              @endif
              @if ($user->coach !== null)
                <x-ui::badge variant="info">{{ __('access::messages.coach_badge') }}</x-ui::badge>
              @endif
            </div>
            <div class="text-xs text-content-muted">{{ '@' . $user->username }} @if($user->job_title) · {{ $user->job_title }} @endif</div>
          </td>
          <td class="px-4 py-3 text-content-secondary">{{ $user->branch?->name ?? '—' }}</td>
          <td class="px-4 py-3 text-content-secondary">
            @if ($user->is_owner)
              {{ __('access::messages.owner_badge') }}
            @else
              {{ __('access::messages.pages_count', ['count' => $user->pageAccesses->count()]) }}
            @endif
          </td>
          <td class="px-4 py-3">
            @if ($user->is_active)
              <x-ui::badge variant="success">{{ __('access::messages.active_badge') }}</x-ui::badge>
            @else
              <x-ui::badge variant="danger-outline">{{ __('access::messages.suspended_badge') }}</x-ui::badge>
            @endif
          </td>
          <td class="px-4 py-3">
            <div class="flex flex-wrap items-center justify-end gap-1.5">
              <x-ui::button type="button" size="sm" variant="ghost" @click="loadActivity('{{ route('users.activity', $user) }}')">
                {{ __('access::messages.activity') }}
              </x-ui::button>
              @if ($policy->canEdit($actor, $user))
                <x-ui::button type="button" size="sm" variant="outline" :data-user="json_encode($userPayload)" x-on:click="editUser = JSON.parse($el.dataset.user)">
                  {{ __('access::messages.edit_user') }}
                </x-ui::button>
              @endif
              @if ($policy->canEditPages($actor, $user))
                <x-ui::button type="button" size="sm" variant="outline" :data-user="json_encode($userPayload)" x-on:click="pagesUser = JSON.parse($el.dataset.user)">
                  {{ __('access::messages.edit_pages') }}
                </x-ui::button>
              @endif
              @if ($policy->canResetPassword($actor, $user))
                <form method="POST" action="{{ route('users.reset-password', $user) }}" class="inline">
                  @csrf
                  <x-ui::button type="submit" size="sm" variant="ghost">{{ __('access::messages.actions.reset_password') }}</x-ui::button>
                </form>
              @endif
              @if ($policy->canSuspend($actor, $user))
                @if ($user->is_active)
                  <form method="POST" action="{{ route('users.suspend', $user) }}" class="inline">
                    @csrf
                    <x-ui::button type="submit" size="sm" variant="danger-outline">{{ __('access::messages.actions.suspend') }}</x-ui::button>
                  </form>
                @else
                  <form method="POST" action="{{ route('users.reactivate', $user) }}" class="inline">
                    @csrf
                    <x-ui::button type="submit" size="sm" variant="outline">{{ __('access::messages.actions.reactivate') }}</x-ui::button>
                  </form>
                @endif
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="px-4 py-8 text-center text-content-muted">{{ __('access::messages.no_users') }}</td>
        </tr>
      @endforelse
    </tbody>
  </table>
  @if ($users->hasPages())
    <div class="border-t border-line px-4 py-3">{{ $users->links() }}</div>
  @endif
</div>
