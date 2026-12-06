<x-ui::stat-card
  variant="dark"
  :label="__('dashboard::messages.stats.active_players')"
  :value="\App\Modules\Shared\Support\Format::number($activeCount)"
  :note="__('dashboard::messages.stats.players_this_month', ['count' => $activatedThisMonth])"
  :hint="__('dashboard::messages.stats.hints.active_players')"
  icon="users"
/>

<x-ui::stat-card
  variant="soft-red"
  :label="__('dashboard::messages.stats.pending_activation')"
  :value="\App\Modules\Shared\Support\Format::number($pendingCount)"
  :note="__('dashboard::messages.stats.registered_from_app')"
  :hint="__('dashboard::messages.stats.hints.pending_activation')"
  icon="user-cog"
/>
