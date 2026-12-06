@props(['rule', 'setting'])
@php
    $enabled = $setting?->is_enabled ?? true;
    $titleAr = $setting?->title_ar ?: __($rule->titleKey(), [], 'ar');
    $titleEn = $setting?->title_en ?: __($rule->titleKey(), [], 'en');
    $bodyAr = $setting?->body_ar ?: __("notifications::rules.{$rule->key()}.body", [], 'ar');
    $bodyEn = $setting?->body_en ?: __("notifications::rules.{$rule->key()}.body", [], 'en');
@endphp

<div x-data="{ openEdit: false }" class="flex items-start justify-between gap-2 rounded-control border border-divider p-3 text-xs">
    <div class="min-w-0">
        <div class="font-bold text-content">{{ __($rule->titleKey()) }}</div>
        <div class="mt-0.5 text-content-secondary">{{ __($rule->descriptionKey()) }}</div>
    </div>
    <div class="flex shrink-0 items-center gap-2">
        <form method="POST" action="{{ route('notifications.rules.update', $rule->key()) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="is_enabled" value="{{ $enabled ? 0 : 1 }}">
            <button type="submit" @class(['rounded-full px-2.5 py-0.5 font-semibold', 'bg-emerald-500/15 text-emerald-700' => $enabled, 'bg-surface-muted text-content-muted' => ! $enabled])>
                {{ $enabled ? 'ON' : 'OFF' }}
            </button>
        </form>
        <x-ui::button type="button" variant="ghost" size="sm" @click="openEdit = true">{{ __('notifications::messages.actions.edit_text') }}</x-ui::button>
    </div>

    <div x-show="openEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-lg rounded-card border border-line bg-surface p-6 shadow-xl" @click.outside="openEdit = false">
            <h3 class="mb-2 text-sm font-bold text-content">{{ __($rule->titleKey()) }}</h3>
            <p class="mb-3 text-xs text-content-muted">{{ implode(', ', array_map(fn ($p) => ":{$p}", $rule->placeholders())) }}</p>
            <form method="POST" action="{{ route('notifications.rules.template', $rule->key()) }}" class="space-y-3">
                @csrf @method('PUT')
                <x-ui::field :label="__('notifications::messages.fields.title_ar')" required><x-ui::input name="title_ar" :value="$titleAr" required /></x-ui::field>
                <x-ui::field :label="__('notifications::messages.fields.title_en')"><x-ui::input name="title_en" :value="$titleEn" dir="ltr" /></x-ui::field>
                <x-ui::field :label="__('notifications::messages.fields.body_ar')" required><x-ui::textarea name="body_ar" rows="2" required>{{ $bodyAr }}</x-ui::textarea></x-ui::field>
                <x-ui::field :label="__('notifications::messages.fields.body_en')"><x-ui::textarea name="body_en" rows="2" dir="ltr">{{ $bodyEn }}</x-ui::textarea></x-ui::field>
                <div class="flex justify-between pt-2">
                    <x-ui::button type="submit" variant="primary" size="sm">{{ __('notifications::messages.actions.save_template') }}</x-ui::button>
                    <x-ui::button type="button" variant="outline" size="sm" @click="openEdit = false">{{ __('banners::messages.actions.cancel') }}</x-ui::button>
                </div>
            </form>
            <form method="POST" action="{{ route('notifications.rules.reset', $rule->key()) }}" class="mt-2">
                @csrf @method('DELETE')
                <x-ui::button type="submit" variant="ghost" size="sm">{{ __('notifications::messages.actions.reset_default') }}</x-ui::button>
            </form>
        </div>
    </div>
</div>
