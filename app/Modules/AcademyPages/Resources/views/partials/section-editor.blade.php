@props(['definition', 'section', 'fieldLang'])

<x-ui::card x-data="{ lang: '{{ $fieldLang === 'en' ? 'en' : 'ar' }}' }">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-divider pb-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-content">{{ __('academy-pages::messages.sections.'.$definition->key()) }}</h2>
                <x-ui::badge :variant="$section->is_visible ? 'success' : 'neutral'">
                    {{ $section->is_visible ? __('academy-pages::messages.meta.shown_in_app') : __('academy-pages::messages.meta.hidden_in_app') }}
                </x-ui::badge>
            </div>
            @if ($section->updated_at)
                <p class="mt-1 text-xs text-content-muted">
                    {{ __('academy-pages::messages.meta.last_edit', ['date' => $section->updated_at->format('Y-m-d H:i'), 'name' => $section->editor?->name ?? 'System']) }}
                </p>
            @endif
        </div>

        @if ($definition->type() !== 'derived')
            <div class="flex items-center gap-1 rounded-control border border-line bg-surface-muted p-1">
                <button type="button" @click="lang = 'ar'" :class="lang === 'ar' ? 'bg-brand text-on-brand' : 'text-content-secondary hover:text-content'" class="rounded-control px-2.5 py-1 text-xs font-semibold transition">AR</button>
                <button type="button" @click="lang = 'en'" :class="lang === 'en' ? 'bg-brand text-on-brand' : 'text-content-secondary hover:text-content'" class="rounded-control px-2.5 py-1 text-xs font-semibold transition">English</button>
            </div>
        @endif
    </div>

    @if ($definition->type() === 'derived')
        <div class="rounded-control border border-divider bg-surface-muted p-4 text-sm text-content">
            <p>{{ __('academy-pages::messages.meta.derived_info', ['count' => $definition->count() ?? 0]) }}</p>
            @if ($definition->manageRoute())
                <div class="mt-3">
                    <x-ui::button variant="outline" size="sm" :href="route($definition->manageRoute())">{{ __('academy-pages::messages.actions.manage') }}</x-ui::button>
                </div>
            @endif
        </div>
    @else
        <form method="POST" action="{{ route('academy.sections.update', $section) }}" class="space-y-3">
            @csrf
            @method('PUT')
            <input type="hidden" name="is_visible" value="1">

            <div x-show="lang === 'ar'" class="space-y-3">
                <x-ui::field :label="__('academy-pages::messages.fields.title').' (AR)'" :error="$errors->first('title_ar')">
                    <x-ui::input name="title_ar" :value="old('title_ar', $section->title_ar)" />
                </x-ui::field>
                @if ($definition->type() === 'article')
                    <x-ui::field :label="__('academy-pages::messages.fields.body').' (AR)'" :error="$errors->first('body_ar')">
                        <x-ui::textarea name="body_ar" rows="5">{{ old('body_ar', $section->body_ar) }}</x-ui::textarea>
                    </x-ui::field>
                @else
                    <x-ui::field :label="__('academy-pages::messages.fields.description').' (AR)'" :error="$errors->first('description_ar')">
                        <x-ui::textarea name="description_ar" rows="2">{{ old('description_ar', $section->description_ar) }}</x-ui::textarea>
                    </x-ui::field>
                @endif
            </div>

            <div x-show="lang === 'en'" x-cloak class="space-y-3">
                <x-ui::field :label="__('academy-pages::messages.fields.title').' (EN)'" :error="$errors->first('title_en')">
                    <x-ui::input name="title_en" :value="old('title_en', $section->title_en)" dir="ltr" />
                </x-ui::field>
                @if ($definition->type() === 'article')
                    <x-ui::field :label="__('academy-pages::messages.fields.body').' (EN)'" :error="$errors->first('body_en')">
                        <x-ui::textarea name="body_en" rows="5" dir="ltr">{{ old('body_en', $section->body_en) }}</x-ui::textarea>
                    </x-ui::field>
                @else
                    <x-ui::field :label="__('academy-pages::messages.fields.description').' (EN)'" :error="$errors->first('description_en')">
                        <x-ui::textarea name="description_en" rows="2" dir="ltr">{{ old('description_en', $section->description_en) }}</x-ui::textarea>
                    </x-ui::field>
                @endif
            </div>

            @if ($definition->supportsCta())
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-ui::field :label="__('academy-pages::messages.fields.cta')">
                        <select name="cta_kind" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                            @foreach (['none', 'whatsapp', 'phone', 'url'] as $kind)
                                <option value="{{ $kind }}" @selected(old('cta_kind', $section->cta_kind) === $kind)>{{ __('academy-pages::messages.cta_kinds.'.$kind) }}</option>
                            @endforeach
                        </select>
                    </x-ui::field>
                    <x-ui::field :label="__('academy-pages::messages.fields.cta_value')">
                        <x-ui::input name="cta_value" :value="old('cta_value', $section->cta_value)" dir="ltr" />
                    </x-ui::field>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                <x-ui::button type="submit" variant="primary" size="sm">{{ __('academy-pages::messages.actions.save_publish') }}</x-ui::button>
            </div>
        </form>
    @endif

    @if ($definition->canHide())
        <form method="POST" action="{{ route('academy.sections.visibility', $section) }}" class="mt-3 border-t border-divider pt-3">
            @csrf
            <input type="hidden" name="visible" value="{{ $section->is_visible ? 0 : 1 }}">
            <x-ui::button type="submit" variant="ghost" size="sm">
                {{ $section->is_visible ? __('academy-pages::messages.actions.hide_section') : __('academy-pages::messages.actions.show_section') }}
            </x-ui::button>
        </form>
    @endif
</x-ui::card>
