<x-layout::app :title="$notification->title">
    <x-ui::page-header :title="$notification->title">
        <x-slot:actions>
            <x-ui::button variant="outline" :href="route('notifications.index')">{{ __('notifications::messages.actions.back') }}</x-ui::button>
            @if ($notification->status === \App\Modules\Notifications\Enums\NotificationStatus::Scheduled)
                <form method="POST" action="{{ route('notifications.cancel', $notification) }}">@csrf<x-ui::button type="submit" variant="danger-outline">{{ __('notifications::messages.actions.cancel_scheduled') }}</x-ui::button></form>
            @endif
            @if ($counts['failed'] > 0)
                <form method="POST" action="{{ route('notifications.retry', $notification) }}">@csrf<x-ui::button type="submit" variant="primary">{{ __('notifications::messages.actions.retry_failed') }}</x-ui::button></form>
            @endif
        </x-slot:actions>
    </x-ui::page-header>

    @if (session('status'))<x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>@endif
    @if (session('error'))<x-ui::alert variant="danger" class="mb-4">{{ session('error') }}</x-ui::alert>@endif

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach (['recipients', 'delivered', 'read', 'failed', 'skipped'] as $metric)
            <x-ui::card class="text-center">
                <div class="text-xs text-content-muted">{{ __('notifications::messages.log.'.$metric) }}</div>
                <div class="text-lg font-bold text-content">{{ $counts[$metric] }}</div>
            </x-ui::card>
        @endforeach
    </div>

    <x-ui::card class="mb-6 space-y-2">
        <p class="text-sm font-bold text-content">{{ $notification->title_ar }}</p>
        <p class="text-sm text-content-secondary">{{ $notification->body_ar }}</p>
        @if ($notification->title_en)
            <p class="pt-2 text-sm font-bold text-content" dir="ltr">{{ $notification->title_en }}</p>
            <p class="text-sm text-content-secondary" dir="ltr">{{ $notification->body_en }}</p>
        @endif
    </x-ui::card>

    <x-ui::card>
        <div class="space-y-2">
            @foreach ($recipients as $rec)
                <div class="flex items-center justify-between border-b border-divider py-2 text-xs text-content">
                    <span>{{ $rec->recipient_type }} #{{ $rec->recipient_id }} ({{ $rec->locale }})</span>
                    <div class="flex items-center gap-2">
                        <span>{{ $rec->push_status->value }}</span>
                        @if ($rec->read_at)<span>· {{ $rec->read_at->format('Y-m-d H:i') }}</span>@endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-3">{{ $recipients->links() }}</div>
    </x-ui::card>
</x-layout::app>
