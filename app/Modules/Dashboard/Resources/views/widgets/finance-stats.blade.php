<x-ui::stat-card
  variant="light"
  :label="__('dashboard::messages.stats.month_revenue')"
  :value="$revenue"
  :hint="__('dashboard::messages.stats.hints.month_revenue')"
  icon="trending-up"
/>

<x-ui::stat-card
  variant="light"
  :label="__('dashboard::messages.stats.month_expenses')"
  :value="$expenses"
  :hint="__('dashboard::messages.stats.hints.month_expenses')"
  icon="wallet"
/>

<x-ui::stat-card
  variant="light"
  :label="__('dashboard::messages.stats.net_profit')"
  :value="$net"
  :note="$netDelta !== null ? __('dashboard::messages.stats.vs_last_month', ['delta' => $netDelta]) : null"
  :hint="__('dashboard::messages.stats.hints.net_profit')"
  icon="credit-card"
/>
