@props(['trip'])

@php
    $isEdit = $trip !== null;
    $action = $isEdit ? route('content.trips.update', $trip) : route('content.trips.store');
@endphp

<x-ui::card x-data="{ lang: 'ar' }">
    <div class="mb-4 flex items-center justify-between border-b border-border-subtle pb-3">
        <h2 class="text-base font-bold text-text-primary">{{ $isEdit ? $trip->title : __('trips::messages.actions.new_trip') }}</h2>
        <div class="flex items-center gap-2">
            <button type="button" @click="lang = 'ar'" :class="lang === 'ar' ? 'bg-brand-primary text-white' : 'bg-surface-elevated text-text-secondary'" class="rounded px-2.5 py-1 text-xs font-semibold">{{ __('trips::messages.fields.ar_tab') }}</button>
            <button type="button" @click="lang = 'en'" :class="lang === 'en' ? 'bg-brand-primary text-white' : 'bg-surface-elevated text-text-secondary'" class="rounded px-2.5 py-1 text-xs font-semibold">{{ __('trips::messages.fields.en_tab') }}</button>
        </div>
    </div>

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate class="space-y-3">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div x-show="lang === 'ar'" class="space-y-3">
            <x-ui::field :label="__('trips::messages.fields.title_ar')" :error="$errors->first('title_ar')" required>
                <x-ui::input name="title_ar" :value="old('title_ar', $trip?->title_ar)" required />
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.description_ar')" :error="$errors->first('description_ar')">
                <x-ui::textarea name="description_ar" rows="2">{{ old('description_ar', $trip?->description_ar) }}</x-ui::textarea>
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.program_ar')" :error="$errors->first('program_ar')">
                <x-ui::textarea name="program_ar" rows="2">{{ old('program_ar', $trip?->program_ar) }}</x-ui::textarea>
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.includes_ar')" :error="$errors->first('includes_ar')">
                <x-ui::textarea name="includes_ar" rows="2">{{ old('includes_ar', $trip?->includes_ar) }}</x-ui::textarea>
            </x-ui::field>
        </div>

        <div x-show="lang === 'en'" x-cloak class="space-y-3">
            <x-ui::field :label="__('trips::messages.fields.title_en')" :error="$errors->first('title_en')">
                <x-ui::input name="title_en" :value="old('title_en', $trip?->title_en)" dir="ltr" />
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.description_en')" :error="$errors->first('description_en')">
                <x-ui::textarea name="description_en" rows="2" dir="ltr">{{ old('description_en', $trip?->description_en) }}</x-ui::textarea>
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.program_en')" :error="$errors->first('program_en')">
                <x-ui::textarea name="program_en" rows="2" dir="ltr">{{ old('program_en', $trip?->program_en) }}</x-ui::textarea>
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.includes_en')" :error="$errors->first('includes_en')">
                <x-ui::textarea name="includes_en" rows="2" dir="ltr">{{ old('includes_en', $trip?->includes_en) }}</x-ui::textarea>
            </x-ui::field>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui::field :label="__('trips::messages.fields.destination')" :error="$errors->first('destination')" required>
                <x-ui::input name="destination" :value="old('destination', $trip?->destination)" required />
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.meeting_point')" :error="$errors->first('meeting_point')">
                <x-ui::input name="meeting_point" :value="old('meeting_point', $trip?->meeting_point)" />
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.starts_on')" :error="$errors->first('starts_on')" required>
                <input type="date" name="starts_on" value="{{ old('starts_on', $trip?->starts_on?->format('Y-m-d')) }}" required class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.ends_on')" :error="$errors->first('ends_on')">
                <input type="date" name="ends_on" value="{{ old('ends_on', $trip?->ends_on?->format('Y-m-d')) }}" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.price')" :error="$errors->first('price')" required>
                <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $trip?->price ?? '0.00') }}" required class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.seats_total')" :error="$errors->first('seats_total')" required>
                <input type="number" min="1" name="seats_total" value="{{ old('seats_total', $trip?->seats_total ?? 40) }}" required class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.registration_opens_at')" :error="$errors->first('registration_opens_at')">
                <input type="datetime-local" name="registration_opens_at" value="{{ old('registration_opens_at', $trip?->registration_opens_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
            <x-ui::field :label="__('trips::messages.fields.payment_due_on')" :error="$errors->first('payment_due_on')">
                <input type="date" name="payment_due_on" value="{{ old('payment_due_on', $trip?->payment_due_on?->format('Y-m-d')) }}" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
        </div>

        <x-ui::field :label="__('trips::messages.fields.cover_image')" :error="$errors->first('cover_image')">
            <x-ui::image-upload
                name="cover_image"
                :preview="$trip?->cover_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($trip->cover_image_path) : ''"
                :button-label="app()->getLocale() === 'ar' ? 'اختيار صورة الغلاف' : 'Choose cover image'"
            />
        </x-ui::field>

        <label class="flex items-center gap-2 text-sm text-text-primary">
            <input type="checkbox" name="notify_on_publish" value="1" @checked(old('notify_on_publish', $trip?->notify_on_publish))>
            <span>{{ __('trips::messages.fields.notify_on_publish') }}</span>
        </label>

        @if ($errors->any())
            <x-ui::alert variant="danger">
                <ul class="list-disc space-y-1 ps-4 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui::alert>
        @endif

        <input type="hidden" name="status" x-ref="statusInput" value="{{ old('status', $trip?->status->value ?? 'draft') }}">

        <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
            <x-ui::button type="submit" x-on:click="$refs.statusInput.value = 'draft'" variant="secondary" size="sm">{{ __('trips::messages.actions.save_draft') }}</x-ui::button>
            <x-ui::button type="submit" x-on:click="$refs.statusInput.value = 'published'" variant="primary" size="sm">{{ __('trips::messages.actions.publish') }}</x-ui::button>
        </div>
    </form>

    @if ($isEdit)
        @include('trips::partials.trip-actions', ['trip' => $trip])
    @endif
</x-ui::card>
