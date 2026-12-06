<x-ui::card x-data="{ showMore: false }">
    <h2 class="mb-3 font-heading text-base font-extrabold text-content">{{ __('notifications::messages.automatic_card') }}</h2>

    <div class="space-y-2">
        @foreach ($primaryRules as $rule)
            @include('notifications::partials.rule-row', ['rule' => $rule, 'setting' => $ruleSettings->get($rule->key())])
        @endforeach
    </div>

    @if ($operationalRules !== [])
        <button type="button" @click="showMore = !showMore" class="mt-4 text-xs font-semibold text-brand hover:underline">
            {{ __('notifications::messages.more_automatic') }} ({{ count($operationalRules) }})
        </button>

        <div x-show="showMore" x-cloak class="mt-3 space-y-2">
            @foreach ($operationalRules as $rule)
                @include('notifications::partials.rule-row', ['rule' => $rule, 'setting' => $ruleSettings->get($rule->key())])
            @endforeach
        </div>
    @endif
</x-ui::card>
