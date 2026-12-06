@props(['selected', 'statuses'])

<form method="POST" action="{{ route('content.complaints.reply', $selected) }}" class="border-t border-border-subtle pt-3 space-y-3">
    @csrf
    <x-ui::field :label="__('complaints::messages.fields.reply_body')" :error="$errors->first('body')" required>
        <x-ui::textarea name="body" rows="3" required maxlength="3000">{{ old('body') }}</x-ui::textarea>
    </x-ui::field>

    <div class="flex flex-wrap items-center justify-between gap-2">
        <select name="status" class="rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm text-text-primary">
            <option value="">{{ __('complaints::messages.fields.reply_status') }}</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}">{{ __('complaints::messages.statuses.'.$status->value) }}</option>
            @endforeach
        </select>

        <x-ui::button type="submit" variant="primary" size="sm">{{ __('complaints::messages.actions.send_reply') }}</x-ui::button>
    </div>
</form>
