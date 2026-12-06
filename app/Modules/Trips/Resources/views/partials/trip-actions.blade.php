@props(['trip'])

<div class="mt-4 flex flex-wrap items-center gap-2 border-t border-border-subtle pt-3">
    @if ($trip->status->value === 'published')
        <form method="POST" action="{{ route('content.trips.unpublish', $trip) }}">
            @csrf
            <x-ui::button type="submit" variant="ghost" size="sm">{{ __('trips::messages.actions.unpublish') }}</x-ui::button>
        </form>
    @endif

    @if ($trip->status->value !== 'cancelled')
        <div x-data="{ openCancel: false }">
            <x-ui::button type="button" variant="warning" size="sm" @click="openCancel = true">{{ __('trips::messages.actions.cancel_trip') }}</x-ui::button>
            <div x-show="openCancel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl bg-surface-base p-6 shadow-xl" @click.outside="openCancel = false">
                    <p class="text-sm text-text-primary">{{ __('trips::messages.meta.confirm_cancel_trip') }}</p>
                    <div class="mt-4 flex justify-end gap-2">
                        <x-ui::button type="button" variant="secondary" size="sm" @click="openCancel = false">{{ __('trips::messages.actions.cancel') }}</x-ui::button>
                        <form method="POST" action="{{ route('content.trips.cancel', $trip) }}">
                            @csrf
                            <x-ui::button type="submit" variant="danger" size="sm">{{ __('trips::messages.actions.confirm_cancel') }}</x-ui::button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($trip->status->value === 'draft' && ! $trip->registrations()->exists())
        <div x-data="{ openDelete: false }">
            <x-ui::button type="button" variant="danger" size="sm" @click="openDelete = true">{{ __('trips::messages.actions.delete') }}</x-ui::button>
            <div x-show="openDelete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl bg-surface-base p-6 shadow-xl" @click.outside="openDelete = false">
                    <p class="text-sm text-text-primary">{{ __('trips::messages.meta.confirm_delete_trip') }}</p>
                    <div class="mt-4 flex justify-end gap-2">
                        <x-ui::button type="button" variant="secondary" size="sm" @click="openDelete = false">{{ __('trips::messages.actions.cancel') }}</x-ui::button>
                        <form method="POST" action="{{ route('content.trips.destroy', $trip) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui::button type="submit" variant="danger" size="sm">{{ __('trips::messages.actions.confirm_delete') }}</x-ui::button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
